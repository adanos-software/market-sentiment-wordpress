# Releasing to WordPress.org

Slug: `adanos-market-sentiment-widgets`. SVN: <https://plugins.svn.wordpress.org/adanos-market-sentiment-widgets>

SVN `trunk/` and the GitHub release ZIP hold only:

- `adanos-market-sentiment-widgets.php`, `uninstall.php`, `readme.txt`, `LICENSE`
- `assets/`, `blocks/`, `includes/`

The top-level SVN `assets/` holds the files of `wordpress-org-assets/`.

1. Raise the version in the plugin header, `ADANOS_RSI_VERSION`, and `Stable tag`. Add the changelog.
2. Run the tests and `wp plugin check adanos-market-sentiment-widgets`.
3. Copy the files to `trunk/`, commit, then `svn cp trunk tags/<version>` and commit. The new version goes live when the stable tag exists.
4. Create the GitHub release `v<version>` with the ZIP.
