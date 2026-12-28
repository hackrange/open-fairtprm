<?php
// Legal contract page: form posts of the obligations card. Included by actions.php inside its try block.
$obSvc = new ContractObligations($db, $clmSvc);
$obId = (int)($_POST['obligation_id'] ?? 0);
$obIn = array_filter(array_intersect_key($_POST, array_flip(['title', 'who', 'kind', 'first_due', 'every_months', 'offset_n', 'offset_unit', 'term_key', 'owner_id', 'backup_id',
    'remind_days', 'proof_needed', 'survives_end', 'version_id', 'source_locator', 'source_quote'])), 'is_string');
$obWhy = is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '';
$flash = ['ok', 'contracts.saved'];
switch ((string)$_POST['op']) {
    case 'obligation_add': $obSvc->add($clmCtx, $clmId, $obIn); $flash = ['ok', 'contracts.ob_added']; break;
    case 'obligation_confirm': $obSvc->confirm($clmCtx, $clmId, $obId, isset($obIn['title']) ? $obIn : null); $flash = ['ok', 'contracts.ob_confirmed']; break;
    case 'obligation_dismiss': $obSvc->dismiss($clmCtx, $clmId, $obId); break;
    case 'obligation_replace': $obSvc->replace($clmCtx, $clmId, $obId, $obIn, $obWhy); break;
    case 'obligation_close': $obSvc->close($clmCtx, $clmId, $obId, $obWhy); break;
    case 'obligation_reassign': $obSvc->reassign($clmCtx, $clmId, $obId, $obIn['owner_id'] ?? 0, $obIn['backup_id'] ?? 0); break;
    case 'obligation_event':
        $obNew = $obSvc->startEvent($clmCtx, $clmId, $obId, is_string($_POST['ref'] ?? null) ? $_POST['ref'] : '', is_string($_POST['trigger_at'] ?? null) ? $_POST['trigger_at'] : '');
        $flash = ['ok', $obNew ? 'contracts.ob_event_saved' : 'contracts.ob_event_known'];
        break;
    case 'obligation_find':
        $clmAiRun(function ($svc) use ($clmCtx, $clmId, &$flash) {
            [$obNew, $obLeft, $obParts] = $svc->findObligations($clmCtx, $clmId);
            $flash = ['ok', $obParts ? 'contracts.ob_found_part' : 'contracts.ob_found', $obNew . ' / ' . ($obNew + $obLeft)];
        });
        break;
    default: $flash = ['err', 'contracts.err_generic'];
}
