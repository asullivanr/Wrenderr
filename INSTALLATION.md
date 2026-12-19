# Wrenderr 1.0.0-rc.1 installation

Use Docker Desktop with Linux containers and Node.js 24 on Windows. Run PowerShell in the offline package directory or the source checkout. Keep this release candidate on loopback. The installer selects local access and binds only to 127.0.0.1. Reserve port 8080 and the Compose project name `wrenderr` for this installation. Use a distinct `-p` project name on every Compose command if you already have a Wrenderr project.

## First run

Check that Docker reports a client and server and that Compose is available. If the per-user Docker Desktop installation is missing from PATH, prepend its resources directory for this shell.

```powershell
$env:Path = "$HOME\AppData\Local\Programs\DockerDesktop\resources\bin;$env:Path"
docker version
docker compose version
node --version
```

Choose one path below for a new site. If you have an existing site, follow [upgrade and rollback](#upgrade-a-local-review). Keep your data outside any folder you plan to discard.

### Offline package

The [licensing guide](docs/licensing.md#obtaining-the-source) describes the included sources. Keep all package directories together when checking the files.

Use a trusted package built for your Linux engine architecture. Check the files before loading. These checks detect damage. They cannot authenticate the publisher. Stop on any error. For separate paths, omit both positional arguments after the image tag and use the generated `compose.yaml` in subsequent commands.

```powershell
Get-Content SHA256SUMS | ForEach-Object {
    $hash, $file = $_ -split '  ', 2
    if ((Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash -ne $hash) { throw "Checksum failed for $file" }
}
docker image load -i wrenderr-1.0.0-rc.1.tar
node install.mjs --image wrenderr:1.0.0-rc.1 .work/first .work/compose.yaml
docker compose -f .work/compose.yaml up --no-build --wait
docker compose -f .work/compose.yaml ps
```

### From source

PHP, Composer and the frontend build run in Docker. Use the following commands once on a clean checkout. For custom paths run `node install.mjs` without arguments and use the resulting `compose.yaml` in place of `.work/compose.yaml`.

```powershell
node install.mjs .work/first .work/compose.yaml
docker compose -f .work/compose.yaml up --build --wait
docker compose -f .work/compose.yaml ps
```

### Claim the site

1. Open [local setup](http://127.0.0.1:8080/setup). Read `setup.token` privately in the configuration directory (here `.work/first/config`). Paste its contents into the form. Keep the token out of URLs, terminal history and logs.
2. Supply a site name, an HTTP or HTTPS origin without a path, a timezone and a homepage mode. Enter the same owner password twice, using at least 12 characters and at most 72 bytes. Use disposable credentials for review.
3. Submit once. Expect **Setup complete**. Opening setup again returns 404. Open [the homepage](http://127.0.0.1:8080/) to see your selected mode. Open [the dashboard](http://127.0.0.1:8080/admin) and sign in with the site password. Use Appearance to customize the site.

The generated file includes absolute paths. Use separate empty directories outside source control for custom mappings. Keep the file and the original directories together for subsequent starts. The default interactive paths are under `wrenderr-data`.

## Upgrade a local review

1. Finish edits and downloads. Stop the original Compose project with the down command below, using its own file and project name. Save a private offline copy of the Compose file and all nine mount directories together, including hidden files. Keep the original 0.8 or 0.9 image available. A [selective ZIP](docs/backups.md) omits the application key and cannot replace this copy.
2. Load the verified offline image as above or build it from the new source checkout with `docker build -t wrenderr:1.0.0-rc.1 .`. Keep the instance ID, paths, loopback binding and access setting. Change the image in the existing Compose file to `wrenderr:1.0.0-rc.1` and remove the entire `build` property. Use the offline Compose up and ps commands with that file. Skip the installer and setup.
3. Sign in with the existing password. Check System information for the new version and allow two minutes for the scheduler and worker timestamps. Check a known file, a published page and the preview of a trusted backup. If setup appears unexpectedly, stop immediately and verify the mounts.
4. To roll back, stop the service, preserve the failed state separately and restore the complete stopped copy to the original paths. Start the original Compose file with the original image using the no-build command below. Changes made after the offline copy will be absent. Never run both versions against the same data.

See [administration](docs/administration.md) for password recovery and [proxy requirements](SECURITY.md) before considering any other network configuration.

## Repeat startup and troubleshooting

```powershell
docker compose -f .work/compose.yaml up --no-build --force-recreate --wait
docker compose -f .work/compose.yaml exec -T wrenderr php artisan wrenderr:verify
docker compose -f .work/compose.yaml logs --tail 20
docker compose -f .work/compose.yaml down
```

The final command stops the service and preserves the bind mounts. The health check requests `/health` through Nginx, PHP-FPM, Laravel and SQLite. It does not monitor the queue or scheduler. The integration test checks those separately.

If startup fails, read the named error and check the [mounts and environment](docs/configuration.md). Restore the original paths, permissions, key and matching database before retrying. Never manufacture a fresh marker, rerun the installer over a configured site or generate a replacement key. If a first boot is interrupted after claiming the marker, preserve the partial directories for inspection. For an empty test installation only, choose a new set of directories and output file.

## ZimaOS differences

ZimaOS has not been tested. No registry image has been published. A Linux host needs its own absolute paths, a locally built image or transferred matching tag and private directories writable by www-data (UID 33 in this image). The installer creates private directories as the invoking user. Check ownership of directories and marker files before starting. When importing into a custom application interface, preserve the bind targets, instance identifier and disabled host-path creation. A Windows build context will not resolve on that host. Keep access private until proxy and owner authentication are verified on the target host.

For a fresh recovery, copy the trusted ZIP into the new backups directory after installation, then choose **Restore from a backup** on the setup page. See [Backups and restoration](docs/backups.md).





