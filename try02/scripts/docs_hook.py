"""変更履歴とMermaidの配布ファイルを仕様書サイトに追加する。"""
from pathlib import Path

from mkdocs.structure.files import File

ROOT = Path(__file__).resolve().parents[1]


def on_files(files, config):
    sources = {
        "changelog.md": "CHANGELOG.md",
        "assets/mermaid.min.js": ".local/docs-assets/mermaid.min.js",
        "assets/mermaid.LICENSE": ".local/docs-assets/mermaid.LICENSE",
    }
    for page, source in sources.items():
        files.append(File.generated(config, page, abs_src_path=str(ROOT / source)))
