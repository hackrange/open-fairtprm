<?php
// Legal contract page: form posts of the service credits card (op 'sla', the step in 'step'). Included by actions.php inside its try block.
$slSvc = new ContractSla($db, $clmSvc);
$slIn = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$slRule = array_filter(array_intersect_key($_POST, array_flip(['title', 'target', 'fee', 'currency', 'fee_months', 'cap_month', 'cap_year', 'claim_days', 'repeat_n', 'repeat_m', 'first_month', 'last_month', 'zone',
    'owner_id', 'backup_id', 'version_id', 'source_locator', 'source_quote'])), 'is_string');
[$slBelow, $slCredit] = [is_array($_POST['below'] ?? null) ? array_values($_POST['below']) : [], is_array($_POST['credit'] ?? null) ? array_values($_POST['credit']) : []];
$slRule['tiers'] = array_map(fn($b, $n) => [$b, $n], array_slice($slBelow, 0, 20), array_slice(array_pad($slCredit, count($slBelow), ''), 0, min(20, count($slBelow))));
$slId = (int)$slIn('sla_id');
$flash = ['ok', 'contracts.saved'];
switch ($slIn('step')) {
    case 'add': $slSvc->add($clmCtx, $clmId, $slRule); $flash = ['ok', 'contracts.sl_added']; break;
    case 'confirm': $slSvc->confirm($clmCtx, $clmId, $slId); $flash = ['ok', 'contracts.sl_confirmed']; break;
    case 'dismiss': $slSvc->dismiss($clmCtx, $clmId, $slId); break;
    case 'replace': $slSvc->replace($clmCtx, $clmId, $slId, $slRule, $slIn('reason')); break;
    case 'close': $slSvc->close($clmCtx, $clmId, $slId, $slIn('last_month'), $slIn('reason')); break;
    case 'reassign': $slSvc->reassign($clmCtx, $clmId, $slId, $slIn('owner_id'), $slIn('backup_id')); break;
    case 'seen': $slSvc->seenRepeat($clmCtx, $clmId, $slId, $slIn('month'), $slIn('reason')); break;
    default: $flash = ['err', 'contracts.err_generic'];
}
