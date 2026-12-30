import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PLUGIN = (ROOT / "adanos-market-sentiment-widgets.php").read_text()
README = (ROOT / "readme.txt").read_text()
SHIPPED = [
    p
    for d in (".", "assets", "blocks", "includes")
    for p in (ROOT / d).glob("*" if d == "." else "**/*")
    if p.suffix in {".php", ".js", ".json", ".css", ".txt", ".md"}
]


def header(name, text):
    return re.search(rf"^[ *]*{name}: *(.+)$", text, re.M).group(1).strip()


def test_versions_agree():
    version = header("Version", PLUGIN)
    assert f"define('ADANOS_RSI_VERSION', '{version}')" in PLUGIN
    assert header("Stable tag", README) == version
    assert f"= {version} =" in README
    for name in ("Requires at least", "Requires PHP"):
        assert header(name, PLUGIN) == header(name, README)


def test_no_retired_domain():
    for path in SHIPPED:
        assert "adanos.org" not in path.read_text(), path


def test_readme_limits_of_wordpress_org():
    assert README.startswith("=== Adanos Market Sentiment Widgets ===")
    assert "Contributors: adanosorg" in README
    assert len(header("Tags", README).split(",")) <= 5
    short = README.split("\n\n")[1]
    assert len(short) <= 150
    shots = re.findall(r"^\d+\. ", README.split("== Screenshots ==")[1].split("==")[0], re.M)
    for number in range(1, len(shots) + 1):
        assert (ROOT / f"wordpress-org-assets/screenshot-{number}.png").is_file()


def test_every_shortcode_is_documented():
    for tag in re.findall(r"add_shortcode\('(\w+)'", PLUGIN):
        assert f"`[{tag}]`" in README, tag


def test_settings_default_passes_browser_validation():
    default = int(re.search(r"'cache_ttl' => (\d+)", PLUGIN).group(1))
    field = re.search(r'min="(\d+)" max="(\d+)" step="(\d+)"', PLUGIN)
    low, high, step = map(int, field.groups())
    assert low <= default <= high
    assert (default - low) % step == 0


def test_blocks_match_the_registration():
    php = (ROOT / "includes/blocks.php").read_text()
    js = (ROOT / "assets/blocks.js").read_text()
    for path in (ROOT / "blocks").glob("*/block.json"):
        block = json.loads(path.read_text())
        assert block["name"] == f"adanos/{path.parent.name}"
        assert f"'{path.parent.name}' =>" in php
        assert f"'{path.parent.name}'" in js


def test_no_inline_style_blocks():
    assert "<style>" not in PLUGIN
    assert "<style>" not in (ROOT / "assets/widgets.js").read_text()
