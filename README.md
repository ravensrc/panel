<p align="center">
  <a href="https://ravensrc.net">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset=".github/assets/logo-dark.svg">
      <img src=".github/assets/logo-light.svg" alt="RavenSRC" height="80">
    </picture>
  </a>
</p>

# RavenSRC Panel

RavenSRC Panel is a free, open-source web interface for managing game servers. Start a server, watch its live console, edit files, and restore backups from your browser.

Install the Panel once and run [RavenSRC Wings](https://github.com/RavenSRC/Wings) on each Linux machine that hosts your game servers. Wings runs the servers in Docker containers and sends their logs and resource usage back to the dashboard.

## Getting started

- [Run the Panel with Docker](.github/docker/README.md) using the [example Compose file](docker-compose.example.yml).
- [Build from source](BUILDING.md) to work on the Laravel and React application.
- In the Panel, open **Administration → Nodes** to add your first machine and get its Wings configuration.

## Supported games

The Panel includes templates for Minecraft, Rust, ARK, Garry’s Mod, Team Fortress 2, and more. Each template, called an **egg**, defines how to install and start a server. You can also import your own eggs.

## Help and contributions

Report Panel bugs in [GitHub Issues](https://github.com/RavenSRC/panel/issues). For security concerns, follow the [private reporting instructions](SECURITY.md). If you’d like to contribute, read the [contributing guide](CONTRIBUTING.md) and [code of conduct](CODE_OF_CONDUCT.md).

## License and attribution

RavenSRC Panel is distributed under the [MIT License](LICENSE.md). It is derived from [Pterodactyl Panel](https://github.com/pterodactyl/panel) by Dane Everitt and contributors. RavenSRC is an independent project and is not affiliated with or endorsed by Pterodactyl.
