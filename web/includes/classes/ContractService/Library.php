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
            $new = $this->guardedVersion((int)$v['version_no'] + 1, 'contracts.lib_err_stale', $then,
                fn() => $this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename']), 'internal', (int)$v['id'], $note));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $new);
        return $new;
    }

    /** addVersion() that ends with $err when somebody else added a version in the meantime (checked behind the lock). */
    private function guardedVersion(int $no, string $err, Closure $then, Closure $add): int
    {
        [$this->nextMustBe, $this->withVersion] = [[$no, $err], $then];
        try {
            return $add();
        } finally {
            [$this->nextMustBe, $this->withVersion] = [null, null];
        }
    }
}
