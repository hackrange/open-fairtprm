# Checking the signature of an image

Each published build of the current release line is signed, starting with the
build that introduced this page. The signature covers the exact image digest.
The build's software bill of materials (CycloneDX) is signed with the same key
and attached to the image in the registry.

Checking is optional. An installation runs and upgrades without it.

## The public key

[fairtprm-release.pub](fairtprm-release.pub). The same key is at
<https://www.fairtprm.com/fairtprm-release.pub>. Compare the two: they are kept
on separate systems, so a changed key in one place shows up.

SHA-256 of the key (DER form):

```
693ce78a8cbd6fc4ef5019d6bcef39d9cd9c19ae0ac073ef84144145b4428ffa
```

```bash
openssl pkey -pubin -in fairtprm-release.pub -outform DER | sha256sum
```

## Check an image

You need [cosign](https://github.com/sigstore/cosign/releases) on the host. The
commands below were tested with version 3.1.7.

```bash
IMAGE=dockerregistry.fairtprm.com/fairtprm
docker pull $IMAGE:v3.1.0
DIGEST=$(docker image inspect --format '{{index .RepoDigests 0}}' $IMAGE:v3.1.0)
echo "$DIGEST"
cosign verify --key fairtprm-release.pub --rekor-threshold=0 "$DIGEST"
```

The check passed when the command ends with exit code 0 and prints
`The signatures were verified against the specified public key`.

`--rekor-threshold=0` is needed because our signatures are not entered in a
public transparency log. cosign prints a warning or a line about the log; the
signature itself is still checked against the key.

Check the digest, not the tag. A tag can move between the check and the start
of the container. To run exactly what you checked, put the digest in your
`docker-compose.yml`:

```yaml
image: dockerregistry.fairtprm.com/fairtprm@sha256:<digest>
```

A pinned installation gets security updates only when you change the digest.

## Get the signed bill of materials

```bash
cosign verify-attestation --key fairtprm-release.pub --rekor-threshold=0 \
  --type cyclonedx "$DIGEST" > sbom-attestation.json
```

## What a valid signature tells you

- The image is byte for byte the one we released.
- The bill of materials attached to it was released by us for that image.

It does not tell you:

- that the image has no defects or vulnerabilities (see
  [ADVISORIES.md](../sbom/ADVISORIES.md) for the open advisories);
- that it is the newest build: older signed builds stay valid;
- how the image was built. No build attestation is published.

The Upgrade button in the application does not check signatures. To rely on
them, upgrade on the host with a digest you checked.

## When the check fails

Do not start the image. `no signatures found` can also mean a build from before
signing began, or a build of the 3.0.1 or 2.6.2 line, which are not signed.
Pull the current tag and check again. If it still fails, open an issue in the
[repository](https://github.com/hackrange/open-fairtprm/issues).

## If the key changes

A new key is announced in the changelog and in both places above, and signed
with the old key when that key is still safe to use. Treat a new key without
such an announcement as a warning sign.
