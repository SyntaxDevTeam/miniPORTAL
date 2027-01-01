# miniPORTAL

miniPORTAL is a lightweight, modular CMS for teams, projects and communities.
This repository contains the official, installable public distribution.

## Installation

See [INSTALL.md](INSTALL.md) for server requirements and the web installer
workflow. In short: place the repository contents in the document root, grant
PHP write access to the documented runtime directories, and open `install.php`.

miniPORTAL requires PHP 8.4 or newer, MySQL or MariaDB, HTTPS in production and
at least one supported OAuth/OIDC provider.

## Distribution scope

The initial public distribution includes Core, installer, templates and these
nine public modules:

- Articles
- CoreAuth
- CoreAuthPolicyExtension
- CorePages
- FileLibrary
- System
- Team
- UserProfile
- Widgets

Licensed extensions are not bundled in the initial installer; where offered,
they may be installed separately as reviewed, signed packages. Source-only
modules are not part of the public distribution. This repository does not
contain local secrets or production data.

## Source and updates

The public repository is updated from the private source repository by a
repeatable distribution publisher. Do not add generated installation secrets or
local runtime data to Git.

miniPORTAL is licensed under the [MIT License](LICENSE).
