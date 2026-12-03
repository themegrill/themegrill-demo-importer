# Starter Templates & Sites Pack by ThemeGrill

Welcome to the Starter Templates & Sites Pack by ThemeGrill repository on GitHub. Here you can browse the source, look at open issues and keep track of development. We recommend all developers to follow the [ThemeGrill blog](https://themegrill.com/blog) to stay up to date about everything happening in the project. You can also [follow @ThemeGrill](https://twitter.com/ThemeGrill) on Twitter for the latest development updates.

If you are not a developer, please use the [Starter Templates & Sites Pack by ThemeGrill plugin page](https://wordpress.org/plugins/themegrill-demo-importer/) on WordPress.org.

## Documentation

- [Starter Templates & Sites Pack by ThemeGrill Documentation](https://themegrill.com/docs/themegrill-demo-importer/)

## Support

This repository is not suitable for support. Please don't use our issue tracker for support requests, but for core, Starter Templates & Sites Pack by ThemeGrill issues only. Support can take place through the appropriate channels:

- [Our community forum on wp.org](https://wordpress.org/support/plugin/themegrill-demo-importer) which is available for all Starter Templates & Sites Pack by ThemeGrill users.

Support requests in issues on this repository will be closed on sight.

## Contributing to Starter Templates & Sites Pack by ThemeGrill

If you have a patch or have stumbled upon an issue with Starter Templates & Sites Pack by ThemeGrill, you can contribute this back to the code. Please read our [contributor guidelines](https://github.com/themegrill/themegrill-demo-importer/blob/master/.github/CONTRIBUTING.md) for more information how you can do this.

## Build with AI through ThemeGrill AI Cloud

For a staged rollout, set `TDI_AI_GATEWAY_URL` in the WordPress site's `wp-config.php` to the HTTPS base URL of the AI Cloud gateway. The gateway must have its Starter Sites routes enabled. With this setting absent, the plugin uses its existing `TDI_AI_API_BASE` backend.

On the first AI request, the plugin registers the site as `starter-sites` and stores its site token in a non-autoloaded WordPress option. In production the gateway must be able to reach `/wp-json/starter-sites/v1/gateway-verify` on the site's registered domain. This requires a publicly reachable WordPress REST endpoint at that path. A registration challenge expires in five minutes and can be consumed once.

Verify the migration on a fresh Zakra site using Describe → Designs → Generate → Preview → Import. Check that progress appears during generation, the generated content is applied locally, and a subsequent request reuses the registration. Quota errors should retain their message and retry delay when supplied.
