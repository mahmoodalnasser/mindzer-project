# Assessment notes

## Part 1 — Local setup in progress

### What I got running

- Pushed the original Mindzer modules to `origin/main` in commit `225c541`.
- Installed Magento Open Source **2.4.8-p5** in developer mode on Ubuntu Linux (amd64). Docker Engine was **29.10.1** and Compose was **5.8.0**.
- Used Docker Magento revision `10361ec8df8cc451f2ca419a6bb523af2dc77180`. The stack used PHP **8.4.28**, MariaDB **11.8**, OpenSearch **3**, RabbitMQ **4.3**, and Valkey **8.1**.
- Verified the Magento CLI version and healthy web, database, search, cache, and RabbitMQ containers. The storefront returned HTTP 200 from the terminal and loaded in the browser after fixing hostname resolution. The installer reported the Admin path as `/admin`. Admin sign-in still needs verification.

### Problems and fixes

| Problem | Cause and fix |
| --- | --- |
| `gh` was missing and device login could not open a browser | Installed GitHub CLI **2.45.0** with `apt`. Ubuntu's `xdg-open` could not launch a browser, so I opened the device login page manually and completed authentication. |
| GitHub rejected repository creation | The intended repository already existed. I added it as `origin` and pushed `main` successfully. |
| RabbitMQ could not bind host port `5672`, so PHP-FPM and Magento could not start | An existing listener already held the port. Repeating the download and setup before changing the mapping produced the same error. I verified `5673` was available and changed the mapping to `127.0.0.1:5673:5672`. RabbitMQ started healthy. Magento continues to use port `5672` inside Docker. |
| The download error still let the original shell chain advance to setup | The Docker Magento download helper can return success after printing an error. The reproduction script checks for the installed Magento Composer package before running setup. |
| HTTPS setup reported a missing certificate authority file and missing `libnss3-tools` | These messages did not stop installation. The setup script created a local CA and generated an HTTPS certificate for `mindzer.test`. |
| Browser reported a DNS error for `mindzer.test` | Ubuntu resolved the name, and `curl` returned HTTP 200 with a direct localhost mapping. Adding the hostname to the browser machine's hosts file resolved browser access. |

### Reproduce on the laptop

On a fresh clone, use a Linux or WSL terminal with Docker Engine, Docker Compose, Git, and access to `sudo`. The installer needs at least 6 GB of RAM available to Docker.

```bash
./scripts/setup-magento.sh
```

When Composer prompts, enter your Adobe Commerce Marketplace public key as the username and the private key as the password. Input is hidden. Composer stores credentials locally. The generated `magento/` tree, including its local configuration and certificates, is ignored by Git.

Open `https://mindzer.test/` and `https://mindzer.test/admin/` after setup. The local Admin account settings are in `magento/env/magento.env`. If the browser runs on Windows and Docker runs in WSL, add `127.0.0.1 mindzer.test` to the Windows hosts file as an administrator and run `ipconfig /flushdns` in PowerShell.

To start an already installed environment, run `cd magento && bin/start`.

### Still to do

- Verify Admin sign-in and load sample products and categories for testing.
- Install Hyvä, create and activate the child theme, then enable both Mindzer modules.
- Add the time spent on Part 1 and the remaining verification results.
