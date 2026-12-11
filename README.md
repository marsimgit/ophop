# ophop

One Page HOme Page

A lightweight, single-file PHP script that achieves what complex solutions do, without unnecessary code, dependencies, or overengineering.

![Screenshot](screenshot.png)

# Simple PHP Dashboard

**A simple, lightweight web dashboard built with a single PHP file.**

Why use complex frameworks, databases and unnecessary dependencies when a single PHP page can do the job?

This project provides a clean, organized dashboard to access local directories, web applications and external links, with virtually zero installation effort.

## ✨ Features

- **Single PHP file** – The entire application runs from one PHP script.
- **Zero dependencies** – No frameworks, libraries, build tools or package managers.
- **No database** – All configuration is handled through simple JSON files.
- **Zero configuration** – Just upload the PHP file and open it in your browser.
- **Automatic discovery** – Automatically detects application directories and their metadata.
- **External and internal links** – Easily add links to web applications running on the same server or anywhere else.
- **Multiple JSON configuration files** – Organize links into separate `links*.json` files.
- **Categories and sorting** – Group applications and links into configurable categories.
- **Custom icons and logos** – Use Unicode icons or image files.
- **Enable/disable entries** – Hide individual applications or links without deleting them.
- **Responsive interface** – Clean, dark-themed layout for desktop, tablets and mobile devices.
- **Category navigation** – Quickly jump between dashboard sections.

## 🚀 Installation

Installation couldn't be simpler.

1. Make sure you have a web server with PHP support (Apache, Nginx, etc.).
2. Copy the PHP file into a directory served by your web server.
3. Open the corresponding URL in your browser.

That's it. No database setup, no installation wizard, no configuration required.

## ⚙️ Configuration

Configuration is entirely optional.

Applications can be discovered automatically from subdirectories. Additional metadata can be provided through a minimal `info.json` file inside each application directory.

External or internal web application links can be defined using one or more JSON files named:

- `links.json`
- `links_apps.json`
- `links_services.json`

This makes it easy to maintain separate collections without modifying the PHP code.

## 🏠 Perfect for Self-Hosted Environments

An ideal solution for homelabs, NAS systems, home servers and small private environments.

Use it as a central access point for all your self-hosted applications, such as:

- Immich
- Jellyfin
- Calibre-Web
- Home Assistant
- Proxmox
- Portainer
- Grafana
- Any other web application running on your server or network.

Simply add a JSON entry with the application's URL, name, category and icon.

## 💡 The Philosophy

**Less code. Less complexity. More functionality.**

No frameworks to maintain, no database to administer, no dependencies to update and no unnecessary layers of abstraction.

Just PHP, a web server and a simple directory structure.

Sometimes, the simplest solution is also the best one.
