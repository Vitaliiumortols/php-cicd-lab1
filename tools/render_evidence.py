from __future__ import annotations

import re
import subprocess
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "docs" / "evidence" / "kolokvium"
FONT_PATH = Path(
    "/Users/vitalijtomenko/.cache/codex-runtimes/"
    "codex-primary-runtime/dependencies/native/libreoffice-headless/"
    "libreoffice/LibreOfficeDev.app/Contents/Resources/fonts/"
    "truetype/DejaVuSansMono.ttf"
)
ANSI = re.compile(r"\x1b\[[0-?]*[ -/]*[@-~]")


def command(*arguments: str) -> str:
    result = subprocess.run(
        arguments,
        cwd=ROOT,
        text=True,
        stdout=subprocess.PIPE,
        stderr=subprocess.STDOUT,
        check=False,
    )
    output = ANSI.sub("", result.stdout).strip()
    if result.returncode != 0:
        raise RuntimeError(f"Command failed ({result.returncode}): {' '.join(arguments)}\n{output}")
    return output


def render_terminal(title: str, command_text: str, lines: list[str], filename: str) -> None:
    width = 1800
    line_height = 29
    header_height = 118
    padding = 46
    height = header_height + padding + max(7, len(lines)) * line_height + padding
    image = Image.new("RGB", (width, height), "#111827")
    draw = ImageDraw.Draw(image)
    regular = ImageFont.truetype(str(FONT_PATH), 22)
    small = ImageFont.truetype(str(FONT_PATH), 18)
    title_font = ImageFont.truetype(str(FONT_PATH), 24)

    draw.rounded_rectangle((18, 18, width - 18, height - 18), radius=18, fill="#0b1220", outline="#334155", width=2)
    for index, color in enumerate(("#ef4444", "#f59e0b", "#22c55e")):
        x = 48 + index * 34
        draw.ellipse((x, 44, x + 18, 62), fill=color)
    draw.text((165, 39), title, font=title_font, fill="#e5e7eb")
    draw.text((48, 78), str(ROOT), font=small, fill="#94a3b8")

    y = header_height
    draw.text((48, y), f"$ {command_text}", font=regular, fill="#60a5fa")
    y += line_height + 12
    for line in lines:
        draw.text((48, y), line[:142], font=regular, fill="#e5e7eb")
        y += line_height

    image.save(OUTPUT / filename, optimize=True)


def main() -> None:
    OUTPUT.mkdir(parents=True, exist_ok=True)

    tests = command("php", "artisan", "test", "--colors=never")
    routes = command("php", "artisan", "route:list", "--except-vendor", "-v", "--no-ansi")
    product_routes = command("php", "artisan", "route:list", "--path=products", "-vv", "--no-ansi")
    route_cache = command("php", "artisan", "route:cache", "--no-ansi")
    command("php", "artisan", "route:clear", "--no-ansi")
    pint = command("./vendor/bin/pint", "--test")

    (OUTPUT / "tests.txt").write_text(tests + "\n", encoding="utf-8")
    (OUTPUT / "route-list.txt").write_text(routes + "\n", encoding="utf-8")
    (OUTPUT / "product-routes.txt").write_text(product_routes + "\n", encoding="utf-8")
    (OUTPUT / "route-cache.txt").write_text(route_cache + "\n", encoding="utf-8")
    (OUTPUT / "pint.txt").write_text(pint + "\n", encoding="utf-8")

    test_lines = tests.splitlines()
    render_terminal(
        "iPhoneHub - automated tests",
        "php artisan test",
        test_lines[-28:],
        "01-tests-success.png",
    )
    render_terminal(
        "iPhoneHub - product routes and middleware",
        "php artisan route:list --path=products -vv",
        product_routes.splitlines(),
        "02-product-routes.png",
    )
    render_terminal(
        "iPhoneHub - production route cache",
        "php artisan route:cache",
        route_cache.splitlines(),
        "03-route-cache-success.png",
    )
    render_terminal(
        "iPhoneHub - Laravel Pint",
        "./vendor/bin/pint --test",
        pint.splitlines(),
        "04-pint-success.png",
    )


if __name__ == "__main__":
    main()
