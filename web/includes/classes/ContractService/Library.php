<?php
// ContractService: versions made from the library of approved texts. A trait of ContractService: methods only.

trait ContractServiceLibrary
{
    /** Version 1 from a template. $then runs in the same transaction: the version and its origin are stored together. */
    public function addFirstVersion(array $c, int $id, string $path, string $name, string $note, Closure $then): int
    {
        return $this->guardedVersion(1, 'contracts.lib_err_started', $then, fn() => $this->addVersion($c, $id, $path, $name, 'internal', null, $note));
    }

    /** The version right after $v, with an approved clause in it. */
    public function addClauseVersion(array $c, int $id, string $bytes, array $v, string $note, Closure $then): int
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ccl_');
        try {
            file_put_contents($tmp, $bytes);
            $new = $this->guardedVersion((int)$v['version_no'] + 1, 'contracts.lib_err_stale', function (int $vid) use ($v, $then) { $this->copyCommentFlags((int)$v['id'], $vid); $then($vid); },
                fn() => $this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename']), 'internal', (int)$v['id'], $note));
        } finally {
            @unlink($tmp);
        }
        return $new;
    }

    /**
     * Save a version made from $latest, the newest one when the work began. Refused with $err when somebody else added one
     * in the meantime: it would leave that person's changes out. $then($versionId) is stored in the same step.
     */
    public function addNext(array $c, int $id, string $path, array $latest, string $note, ?Closure $then = null, string $err = 'contracts.err_sas_newer', ?string $name = null): int
    {
        return $this->guardedVersion((int)$latest['version_no'] + 1, $err, $then,
            fn() => $this->addVersion($c, $id, $path, $name ?? $this->versionName($id, (string)$latest['original_filename']), 'internal', (int)$latest['id'], $note));
    }

    /** A version made from any earlier one of ours, such as a copy that was away for review. $then as in addNext(). */
    public function addAfter(array $c, int $id, string $path, string $name, array $from, string $note, Closure $then): int
    {
        return $this->guardedVersion(null, '', $then, fn() => $this->addVersion($c, $id, $path, $name, 'internal', (int)$from['id'], $note));
    }

    /** addVersion() that ends with $err when somebody else added a version in the meantime (checked behind the lock). Null: any number. */
    private function guardedVersion(?int $no, string $err, ?Closure $then, Closure $add): int
    {
        [$this->nextMustBe, $this->withVersion] = [$no === null ? null : [$no, $err], $then];
        try {
            return $add();
        } finally {
            [$this->nextMustBe, $this->withVersion] = [null, null];
        }
    }
}
