<?php
/**
 * ContractObligations: the items of an obligation (one per date or event) and when they are due.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractObligationsItems
{
    /** Items are made this many days before the reminder starts, so that nothing depends on one run of the job. */
    private static int $AHEAD = 31;

    /** Is work under this contract still owed? $dueAt: of one item, null for new items. */
    private static function owed(array $o, array $k, ?string $dueAt = null): bool
    {
        if ($k['status'] === 'executed' || !empty($o['survives_end'])) return true;
        return $dueAt !== null && in_array($k['status'], ContractService::CLOSED, true) && $dueAt <= (string)$k['status_changed_at'];
    }

    /** SQL of the same rule, for lists: o = obligations, i = items, k = contracts. */
    private static function owedSql(): string
    {
        return "(k.status = 'executed' OR o.survives_end = 1 OR (k.status IN ('expired', 'terminated') AND i.due_at IS NOT NULL AND i.due_at <= k.status_changed_at))";
    }

    /**
     * Make the dated items that are missing: every date up to the reminder window, and always the next one. A run
     * after a long stop makes up each missed date once. Returns how many were made.
     */
    private function makeItems(array $o): int
    {
        if ($o['status'] !== 'confirmed' || $o['kind'] === 'event') return 0;
        $k = $this->contract((int)$o['contract_id']);
        if (!$k || !self::owed($o, $k)) return 0;
        $zone = (string)$o['zone'];
        $today = (new DateTimeImmutable($this->now(), new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone));
        $made = 0;
        if ($o['kind'] === 'once') {
            $days = $o['items_after'] !== null && (string)$o['first_due'] <= (string)$o['items_after'] ? [] : [(string)$o['first_due']];
        } else {
            $until = $today->modify('+' . ((int)$o['remind_days'] + self::$AHEAD) . ' days')->format('Y-m-d');
            $last = $this->db->fetchOne("SELECT MAX(item_key) k FROM contract_obligation_items WHERE obligation_id = :o", [':o' => (int)$o['id']])['k'] ?? null;
            $after = max((string)$last, (string)$o['items_after']) ?: null;
            $days = ContractObligationClock::series((string)$o['first_due'], (int)$o['every_months'], $until, $after);
            $newest = $days ? end($days) : (string)$after;
            // A yearly date is on the list long before its reminder. Not after a full batch: the next run goes on from there.
            if (count($days) < 120 && ($newest === '' || $newest < $today->format('Y-m-d'))) $days = array_merge($days, $this->nextDay($o, max($newest, $until)));
        }
        foreach ($days as $d) $made += $this->putItem((int)$o['id'], $d, null, ContractObligationClock::endOfDay($d, $zone), false);
        return $made;
    }

    /** What the old rule leaves to its successor: a date before one that is already done, and a waiver. */
    private function carry(array $o, array $old, string $after): void
    {
        $key = (string)$old['item_key'];
        if ($o['kind'] !== 'event' && $after !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $key) && $key <= $after) {
            $same = $o['kind'] === 'once' ? $key === (string)$o['first_due']
                : in_array($key, ContractObligationClock::series((string)$o['first_due'], (int)$o['every_months'], $key, (new DateTimeImmutable($key))->modify('-1 day')->format('Y-m-d'), 1), true);
            if ($same) $this->putItem((int)$o['id'], $key, null, ContractObligationClock::endOfDay($key, (string)$o['zone']), false);
        }
        if ($old['state'] === 'waived') $this->db->update('contract_obligation_items', ['state' => 'waived', 'waived_until' => $old['waived_until']],
                                                          "obligation_id = :o AND item_key = :k AND state = 'open'", [':o' => (int)$o['id'], ':k' => $key]);
    }

    private function nextDay(array $o, string $after): array
    {
        $far = ContractObligationClock::addMonths(max($after, (string)$o['first_due']), (int)$o['every_months']);
        return ContractObligationClock::series((string)$o['first_due'], (int)$o['every_months'], $far, $after, 1);
    }

    private function putItem(int $obligationId, string $key, ?string $trigger, ?string $due, bool $unclear): int
    {
        // The unique key decides when two workers make the same item at once.
        return $this->db->query("INSERT IGNORE INTO contract_obligation_items (obligation_id, item_key, trigger_at, due_at, unclear, created_at)
                                 VALUES (:o, :k, :t, :d, :u, :n)", [':o' => $obligationId, ':k' => $key, ':t' => $trigger, ':d' => $due, ':u' => $unclear ? 1 : 0, ':n' => $this->now()])->rowCount();
    }

    /** [due time, do the agreements disagree]: the time after an event, from the rule or from the governing term. */
    private function eventDue(array $o, ?string $trigger): array
    {
        if ($trigger === null) return [null, false];
        [$n, $unit] = [$o['offset_n'], (string)$o['offset_unit']];
        if ((string)$o['term_key'] !== '') {
            $day = (new DateTimeImmutable($trigger, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone((string)$o['zone']))->format('Y-m-d');
            $r = (new ContractTermsService($this->db))->resolve(null, (int)$o['contract_id'], (string)$o['term_key'], $day);
            if ($r['state'] !== 'ok' || $r['value']['value_num'] === null) return [null, true];
            $n = (int)floor((float)$r['value']['value_num']); $unit = self::TERMS[$o['term_key']];
            if ($n > ContractObligationClock::MOST[$unit]) return [null, true];
        }
        return [ContractObligationClock::due($trigger, (int)$n, $unit, (string)$o['zone'], self::holidays()), false];
    }

    private function makeEvent(array $o, string $key, ?string $trigger): int
    {
        [$due, $unclear] = $this->eventDue($o, $trigger);
        return $this->putItem((int)$o['id'], $key, $trigger, $due, $unclear);
    }

    /**
     * Something happened that starts the clock. $ref names it ("INC-1042"): the same reference counts once. $at is the
     * local time it became known, or '' when nobody knows yet; then the item asks for it and has no due time.
     */
    public function startEvent(array $c, int $contractId, int $id, string $ref, string $at): bool
    {
        $ref = self::text($ref, 80);
        if ($ref === '') throw new InvalidArgumentException('contracts.err_ob_ref');
        $trigger = $this->localToUtc($at);
        return $this->inOne(function () use ($c, $contractId, $id, $ref, $trigger) {
            $k = $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] !== 'confirmed' || $o['kind'] !== 'event' || !self::owed($o, $k)) throw new InvalidArgumentException('contracts.err_ob_state');
            if ($this->makeEvent($o, $ref, $trigger) !== 1) return false;
            $this->log($c, $contractId, 'obligation_event', ['obligation' => $id, 'title' => $o['title'], 'ref' => $ref, 'at' => $trigger]);
            return true;
        });
    }

    /** Set or correct when an event became known, while its item is open. */
    public function setStart(array $c, int $contractId, int $itemId, string $at): void
    {
        $trigger = $this->localToUtc($at);
        if ($trigger === null) throw new InvalidArgumentException('contracts.err_date');
        $this->inOne(function () use ($c, $contractId, $itemId, $trigger) {
            $this->forLegal($c, $contractId, true);
            $i = $this->lockItem($itemId, $contractId);
            if ($i['kind'] !== 'event' || $i['state'] !== 'open') throw new InvalidArgumentException('contracts.err_ob_state');
            [$due, $unclear] = $this->eventDue($i, $trigger);
            $this->db->update('contract_obligation_items', ['trigger_at' => $trigger, 'due_at' => $due, 'unclear' => $unclear ? 1 : 0], 'id = :id', [':id' => $itemId]);
            $this->log($c, $contractId, 'obligation_start', ['item' => $itemId, 'title' => $i['title'], 'ref' => $i['item_key'], 'from' => $i['trigger_at'], 'to' => $trigger]);
        });
    }

    /** A local 'Y-m-dTH:i' as UTC; '' is null. Never in the future. */
    private function localToUtc(string $at): ?string
    {
        $at = str_replace(' ', 'T', trim($at));
        if ($at === '') return null;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $at);
        if (!$d || $d->format('Y-m-d\TH:i') !== $at || $at < '2000') throw new InvalidArgumentException('contracts.err_date');
        $utc = $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        if ($utc > $this->now()) throw new InvalidArgumentException('contracts.err_nt_future');
        return $utc;
    }

    /**
     * For the job: missing dates, ended waivers, and due times that an amendment changed. Finished items never
     * change. Returns ['made' => n, 'moved' => n, 'reopened' => n, 'errors' => [...]].
     */
    public function refresh(): array
    {
        $st = ['made' => 0, 'moved' => 0, 'reopened' => 0, 'errors' => []];
        $sys = ['uid' => 0, 'name' => 'System', 'ip' => ''];
        $rules = $this->db->fetchAll("SELECT o.* FROM contract_obligations o JOIN contracts k ON k.id = o.contract_id WHERE o.status = 'confirmed' AND k.inactive = 0");
        foreach ($rules as $o) {
            try {
                // Read again under the lock: somebody may have closed it since.
                $st['made'] += $this->inOne(function () use ($o) {
                    $this->contract((int)$o['contract_id'], true);
                    return $this->makeItems($this->rule((int)$o['contract_id'], (int)$o['id']));
                });
                if ((string)$o['term_key'] !== '') $st['moved'] += $this->recalculate($sys, $o);
            } catch (Throwable $e) {
                $st['errors'][] = 'obligation ' . (int)$o['id'] . ': ' . $e->getMessage();
            }
        }
        $today = (new DateTimeImmutable($this->now(), new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d');
        foreach ($this->db->fetchAll("SELECT i.id, o.contract_id, o.title FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id
                                       WHERE i.state = 'waived' AND i.waived_until < :d", [':d' => $today]) as $i) {
            $n = $this->db->update('contract_obligation_items', ['state' => 'open', 'waived_until' => null], "id = :id AND state = 'waived'", [':id' => (int)$i['id']]);
            if ($n !== 1) continue;
            $st['reopened']++;
            $this->svc->logEvent((int)$i['contract_id'], $sys, 'obligation_reopened', ['item' => (int)$i['id'], 'title' => $i['title']]);
        }
        return $st;
    }

    private function recalculate(array $c, array $o): int
    {
        $moved = 0;
        foreach ($this->db->fetchAll("SELECT id, item_key, trigger_at, due_at, unclear FROM contract_obligation_items WHERE obligation_id = :o AND state = 'open' AND trigger_at IS NOT NULL",
                                     [':o' => (int)$o['id']]) as $i) {
            [$due, $unclear] = $this->eventDue($o, (string)$i['trigger_at']);
            // The agreements disagree now: the last known time stays, marked as unclear, until a person settles it.
            if ($unclear) $due = $i['due_at'];
            if ($due === $i['due_at'] && (int)$unclear === (int)$i['unclear']) continue;
            $this->inOne(function () use ($c, $o, $i, $due, $unclear, &$moved) {
                $n = $this->db->update('contract_obligation_items', ['due_at' => $due, 'unclear' => $unclear ? 1 : 0], "id = :id AND state = 'open' AND trigger_at = :t",
                                       [':id' => (int)$i['id'], ':t' => $i['trigger_at']]);
                if ($n !== 1) return;
                $moved++;
                $this->svc->logEvent((int)$o['contract_id'], $c, 'obligation_moved',
                    ['item' => (int)$i['id'], 'title' => $o['title'], 'ref' => $i['item_key'], 'from' => $i['due_at'], 'to' => $due, 'unclear' => $unclear]);
            });
        }
        return $moved;
    }
}
