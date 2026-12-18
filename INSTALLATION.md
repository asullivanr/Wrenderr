# Wrenderr - Local installation for 0.9

Use Docker Desktop with Linux containers and Node.js 24 on Windows. PHP, Composer and the frontend build run in Docker. Run the commands from the project root in PowerShell. Keep this development build on loopback. The installer selects local access and binds only to 127.0.0.1.

## First run

Check that Docker reports a client and server and that Compose is available. If the per-user Docker Desktop installation is missing from PATH, prepend its resources directory for this shell.

```powershell
$env:Path = "$HOME\AppData\Local\Programs\DockerDesktop\resources\bin;$env:Path"
docker version
docker compose version
node --version
```

For the disposable review layout, use the following commands once on a clean checkout. Skip the installer if the Compose file already exists. To choose each directory interactively instead, run `node install.mjs` without arguments and use the resulting `compose.yaml` in place of `.work/compose.yaml`.

```powershell
node install.mjs .work/first .work/compose.yaml
docker compose -f .work/compose.yaml up --build --wait
docker compose -f .work/compose.yaml ps
```

1. Open [local setup](http://127.0.0.1:8080/setup). Read `setup.token` privately in the configuration directory (here `.work/first/config`). Paste its contents into the form. Keep the token out of URLs, terminal history and logs.
2. Supply a site name, an HTTP or HTTPS origin without a path, a timezone and a homepage mode. Enter the same owner password twice, using at least 12 characters and at most 72 bytes. Use disposable credentials for review.
3. Submit once. Expect **Setup complete**. Opening setup again returns 404. Open [the homepage](http://127.0.0.1:8080/) to see your selected mode. Open [the dashboard](http://127.0.0.1:8080/admin) and sign in with the site password. Use Appearance to customize the site.

The generated file includes absolute paths. Use separate empty directories outside source control for custom mappings. Keep the file and the original directories together for subsequent starts. The default interactive paths are under `wrenderr-data`.

## Upgrade a local 0.8 review

1. Finish edits and downloads. Stop the original Compose project with the down command below, using its own file and project name. Save a private offline copy of the Compose file and all nine mount directories together, including hidden files. Keep the original 0.8 image available. A [selective ZIP](docs/backups.md) omits the application key and cannot replace this copy.
2. Keep the instance ID, paths, loopback binding and local access setting. Change the image in the existing Compose file to `wrenderr:0.9.0-alpha.1`. Check that the build context points to the updated checkout. Use the first-run Compose up and ps commands with that file. Skip the installer and setup.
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





