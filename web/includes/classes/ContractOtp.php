<?php
/**
 * One-time code limits for the contract portal and signing links, counted
 * atomically in the database.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every attempt and every send is claimed with one conditional UPDATE and
 * acted on only when that UPDATE changed the row. Reading the counters first
 * and writing "old value + 1" back let parallel requests (each from its own
 * session) pass the same check and get far more than the allowed guesses.
 *
 * The using class has $db and the constants OTP_TTL, OTP_TRIES, OTP_GAP,
 * OTP_PER_HOUR and LOCK_AFTER. Tables have the columns otp_hash,
 * otp_expires_at, otp_tries, otp_sent_at, otp_window_at, otp_sends and
 * failed_total. $open is a fixed SQL condition (no user input) for "the
 * link is still usable", e.g. "locked_at IS NULL".
 */
trait ContractOtp
{
    /** Claim a code send. Returns 'ok' | 'wait' | 'limit'. */
    private function otpClaimSend(string $table, int $id): string
    {
        $now = time();
        $n = gmdate('Y-m-d H:i:s', $now);
        $hour = gmdate('Y-m-d H:i:s', $now - 3600);
        // Assignments run left to right: otp_sends reads otp_window_at before it changes.
        $st = $this->db->query(
            "UPDATE `$table` SET
                otp_sends = IF(otp_window_at IS NULL OR otp_window_at <= :h1, 1, otp_sends + 1),
                otp_window_at = IF(otp_window_at IS NULL OR otp_window_at <= :h2, :n1, otp_window_at),
                otp_sent_at = :n2
              WHERE id = :id
                AND (otp_sent_at IS NULL OR otp_sent_at <= :gap)
                AND (otp_window_at IS NULL OR otp_window_at <= :h3 OR otp_sends < :max)",
            [':h1' => $hour, ':h2' => $hour, ':h3' => $hour, ':n1' => $n, ':n2' => $n,
             ':gap' => gmdate('Y-m-d H:i:s', $now - self::OTP_GAP), ':max' => self::OTP_PER_HOUR, ':id' => $id]);
        if ($st->rowCount() === 1) return 'ok';
        $r = $this->db->fetchOne("SELECT otp_sent_at FROM `$table` WHERE id = :id", [':id' => $id]);
        $sent = $r && $r['otp_sent_at'] ? (int)strtotime($r['otp_sent_at'] . ' UTC') : 0;
        return $sent > $now - self::OTP_GAP ? 'wait' : 'limit';
    }

    /** Store a new code (after otpClaimSend). */
    private function otpStore(string $table, int $id, string $hash): void
    {
        $this->db->query("UPDATE `$table` SET otp_hash = :h, otp_expires_at = :e, otp_tries = 0 WHERE id = :id",
                         [':h' => $hash, ':e' => gmdate('Y-m-d H:i:s', time() + self::OTP_TTL), ':id' => $id]);
    }

    /**
     * Check a code against the stored hash. $expect is the hash the right
     * code produces for this row. Returns 'ok' | 'wrong' | 'expired' and the
     * fresh failed_total (for the caller's lock decision).
     */
    private function otpCheck(string $table, int $id, string $open, callable $expect, string $code): array
    {
        $row = $this->db->fetchOne("SELECT otp_hash FROM `$table` WHERE id = :id", [':id' => $id]);
        $oh = $row ? (string)$row['otp_hash'] : '';
        if ($oh === '') return ['expired', 0];
        // One attempt, claimed before the code is compared.
        $st = $this->db->query(
            "UPDATE `$table` SET otp_tries = otp_tries + 1, failed_total = failed_total + 1
              WHERE id = :id AND otp_hash = :oh AND otp_tries < :max AND otp_expires_at > :n AND $open",
            [':id' => $id, ':oh' => $oh, ':max' => self::OTP_TRIES, ':n' => gmdate('Y-m-d H:i:s')]);
        if ($st->rowCount() !== 1) return ['expired', 0];
        $good = preg_match('/^\d{6}$/', $code) === 1 && hash_equals($oh, (string)$expect($code));
        if ($good) {
            // The code works once; the attempt is not a failure.
            $st = $this->db->query(
                "UPDATE `$table` SET otp_hash = NULL, otp_expires_at = NULL, otp_tries = 0,
                        failed_total = GREATEST(failed_total, 1) - 1, verified_at = :n
                  WHERE id = :id AND otp_hash = :oh",
                [':n' => gmdate('Y-m-d H:i:s'), ':id' => $id, ':oh' => $oh]);
            return [$st->rowCount() === 1 ? 'ok' : 'expired', 0];
        }
        $f = $this->db->fetchOne("SELECT failed_total FROM `$table` WHERE id = :id", [':id' => $id]);
        return ['wrong', (int)($f['failed_total'] ?? 0)];
    }
}
