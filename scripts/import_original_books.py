"""Import Hirogawa's own twelve-volume series from saved original pages."""

from __future__ import annotations

import argparse
import getpass
import mimetypes
import os
import re
from pathlib import Path

import requests
from bs4 import BeautifulSoup


ROOT = Path(__file__).resolve().parents[1]
HTML_DIR = ROOT / "html"
BASE_URL = os.environ.get("SITE_BASE", "http://127.0.0.1:8000").rstrip("/")
SALE_LABEL = "\u8ca9\u58f2\u4e2d"
AUTHOR = "\u51b6\u6587\u5f6a"
DETAIL_MARKER = "\u305d\u306e\u7b2c\uff12\u518a\u3067\u306f"


def load_cards() -> list[dict]:
    for page in HTML_DIR.glob("*.html"):
        soup = BeautifulSoup(page.read_text(encoding="utf-8"), "html.parser")
        headings = [h for h in soup.find_all("h5") if SALE_LABEL in h.get_text()]
        if len(headings) != 12:
            continue

        cards = []
        for heading in headings:
            card = heading.parent.parent
            text = list(card.stripped_strings)
            image = card.find("img")
            volume = int(re.search(r"\d+", text[0]).group())
            cover = (page.parent / image["src"]).resolve()
            if not cover.is_file() or cover.stat().st_size > 5 * 1024 * 1024:
                raise ValueError(f"Missing or oversized cover for volume {volume}")
            cards.append({
                "volume": volume,
                "title": text[0],
                "description": text[1],
                "cover_file": cover,
            })

        if {card["volume"] for card in cards} != set(range(1, 13)):
            raise ValueError("The saved page does not contain volumes 1 through 12")

        for detail_page in HTML_DIR.glob("*.html"):
            if detail_page == page:
                continue
            detail = BeautifulSoup(detail_page.read_text(encoding="utf-8"), "html.parser")
            node = detail.find(string=lambda value: value and DETAIL_MARKER in value)
            if node:
                next(card for card in cards if card["volume"] == 2)["description"] = node.parent.get_text(" ", strip=True)
                break
        return sorted(cards, key=lambda card: card["volume"])

    raise ValueError("Could not find the original twelve-volume catalog")


def request_json(session: requests.Session, method: str, path: str, **kwargs):
    response = session.request(method, BASE_URL + path, timeout=45, **kwargs)
    if not response.ok:
        raise RuntimeError(f"{method} {path} returned HTTP {response.status_code}: {response.text[:300]}")
    return response.json()


def upload_cover(session: requests.Session, path: Path) -> str:
    content_type = mimetypes.guess_type(path.name)[0] or "application/octet-stream"
    with path.open("rb") as source:
        result = request_json(
            session,
            "POST",
            "/api/admin/upload",
            files={"file": (path.name, source, content_type)},
        )
    url = result["url"]
    if url.startswith("/uploads/"):
        url = BASE_URL + url
    if not url.startswith(BASE_URL + "/uploads/"):
        raise RuntimeError(f"Unexpected upload URL: {url}")
    with session.get(url, stream=True, timeout=45) as response:
        if not response.ok or not response.headers.get("Content-Type", "").startswith("image/"):
            raise RuntimeError(f"Uploaded cover is not publicly readable: HTTP {response.status_code}")
    return url


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--apply", action="store_true", help="Write to the configured bookstore API")
    args = parser.parse_args()

    cards = load_cards()
    session = requests.Session()
    session.headers.update({"Accept": "application/json", "Origin": BASE_URL})
    current = request_json(session, "GET", "/api/books?pageSize=100")["items"]
    by_title = {book["title"]: book for book in current}

    for card in cards:
        action = "update" if card["title"] in by_title else "create"
        print(f"{action}: {card['title']} ({card['cover_file'].name})")
    if not args.apply:
        return

    username = input("Admin username: ").strip()
    password = getpass.getpass("Admin password: ")
    login = request_json(
        session,
        "POST",
        "/api/admin/login",
        json={"username": username, "password": password},
    )
    password = ""
    token = login["token"]
    session.headers["Authorization"] = f"Bearer {token}"
    created = updated = 0
    authenticated = False
    try:
        request_json(session, "GET", "/api/admin/nav")
        authenticated = True
        for card in cards:
            existing = by_title.get(card["title"])
            cover = existing.get("cover") if existing else None
            if not cover:
                cover = upload_cover(session, card["cover_file"])

            data = {
                "title": card["title"],
                "author": AUTHOR,
                "cover": cover,
                "price": 0,
                "isbn": None,
                "publishDate": None,
                "category": "bungaku",
                "description": card["description"],
                "onSale": True,
                "amazonUrl": None,
                "sortWeight": 13 - card["volume"],
            }
            if existing:
                request_json(session, "PUT", f"/api/books/{existing['id']}", json=data)
                updated += 1
            else:
                new_book = request_json(session, "POST", "/api/books", json=data)
                by_title[card["title"]] = new_book
                created += 1
            print(f"saved: {card['title']}")

        books = request_json(session, "GET", "/api/books?pageSize=100")["items"]
        verified = {book["title"]: book for book in books}
        for card in cards:
            book = verified.get(card["title"])
            if not book or book["author"] != AUTHOR or not book["cover"]:
                raise RuntimeError(f"Public verification failed: {card['title']}")
        print(f"Verified 12 volumes: created={created}, updated={updated}")
    finally:
        try:
            request_json(session, "POST", "/api/admin/logout")
            if authenticated:
                check = session.get(BASE_URL + "/api/admin/nav", timeout=45)
                if check.status_code != 401:
                    raise RuntimeError(f"Logout verification returned HTTP {check.status_code}")
                print("Temporary login token revoked")
        except Exception as error:
            print(f"Token logout failed: {error}")


if __name__ == "__main__":
    main()
