# README: Providence version 2.1.0

### About CollectiveAccess

CollectiveAccess is collections management and presentation software maintained by Whirl-i-Gig and contributed to by the open-source community. The CollectiveAccess project began in 2003 as a response to the lack of non-commercial, affordable, open-source solutions for digital collections management. Almost two decades later, CollectiveAccess has projects on 5 continents, providing hundreds of institutions with configurable, up-to-date collections management software.

A web-based suite of applications providing a framework for management, description, and discovery of complex digital and physical collections in museum, archival, and research contexts, CollectiveAccess consists of two applications: Providence and Pawtucket2. Providence, the “back-end” cataloging component of CollectiveAccess, is highly configurable and can support a variety of metadata standards, data types, and media formats, including document, images, audio, video and 3d. Pawtucket2 is CollectiveAccess' general purpose public-access publishing tool, enabling creation of interactive web sites around data managed with Providence. (You can learn more about Pawtucket2 at https://github.com/collectiveaccess/pawtucket2)

CollectiveAccess is freely available under the open source GNU Public License version 3, meaning that it is free to download, use and share without licensing restrictions.

### About CollectiveAccess 2.1.0

This version of CollectiveAccess is compatible with PHP versions 8.4, 8.5 and 8.6. It cannot be run with PHP versions prior to 8.4. 

### What's New in 2.1
CollectiveAccess version 2.1 offers a wide range of new and improved features and functionality, including: 

* "Exit" functionality to export all system data and media as a set of self-documenting XML files and associated media files.
* Ability for privileged users to revert deletion of records.
* Workflow tools for managing inventories and packing of items in crates and other carriers.
* New system for definition and creation of reports, supporting additional PDF-generating backend and support for report formats shared across multiple contexts (summaries, results and sets).
* Support for multifactor authentication when using standalone logins (Eg. without a single-sign-on system).
* Modular system for transcription of audio and video files, supporting local transcription and transcription via commercial service providers.
* Expanded batch editing capabilities.
* Improved support for logical expressions in display templates, imports and reports.
* Support for restriction of delete privileges by record type.


* ... and many many bug fixes and improvements ...

### Installation

To install CollectiveAccess version 2.1, first make sure your server meets all of the [requirements](https://docs.collectiveaccess.org/providence/user/setup/systemReq). Then follow the [installation instructions](https://docs.collectiveaccess.org/providence/user/setup/install/). 

### Updating from Providence version 2.0 or later

NOTE: The update process is relatively safe and rarely, if ever, causes data loss. That said, **BACKUP YOUR EXISTING DATABASE AND CONFIGURATION** prior to updating. You almost certainly will not need the backup, but if you do you'll be glad it's there.

To update from a version 2.0.x installation decompress the CollectiveAccess Providence 2.1 tar.gz or zip file, and replace the files in your existing installation with those in the update. Take care to preserve your media directory, local configuration directory (`app/conf/local`), any local print templates (`app/printTemplates`) and your setup.php file. For notes on this process see https://docs.collectiveaccess.org/providence/user/upgrades/upgrade-ca-inplace-git.

Once the updated code and configuration are in place, navigate in your web browser to the login screen. You will see a message like this:

```
Your database is out-of-date. Please install all schema migrations starting with migration #xxx. Click here to automatically apply the required updates, or see the update HOW-TO for instructions on applying database updates manually.
```
 
The migration number may vary depending upon the specific version of 2.0.x you're upgrading from. 

### Installing development versions

The latest development versions are available on GitHub in branches prefixed with `dev/`. If you are not sure what to run, use a release. If you are looking to work with an in-development feature, you can install a development branch using these steps:

1. Clone this repository into the location where you wish it to run using `git clone https://github.com/collectiveaccess/providence`.
2. By default, the newly cloned repository will use the main branch, which contains code for the current release. Choose the `develop` branch by running from within the cloned repository `git checkout develop`.
3. Install the PHP package manager [Composer](https://getcomposer.org) if you do not already have it installed on your server.
4. Run `composer` from the root of the cloned repository with `composer.phar install`. This will download and install all required 3rd party software libraries. 
5. Follow the release version installation instructions to complete the installation.

### Useful Links

* Web site: https://collectiveaccess.org
* Documentation: https://docs.collectiveaccess.org
* Demo: https://demo.collectiveaccess.org/
* Installation instructions: https://docs.collectiveaccess.org/providence/user/setup/installation.html
* Forum: https://www.collectiveaccess.org/support

To report issues please use GitHub Issues: https://github.com/collectiveaccess/providence/issues 

### Other modules

Pawtucket2: https://github.com/collectiveaccess/pawtucket2 (The public access front-end application for Providence)
