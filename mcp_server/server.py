import os
import re
from pathlib import Path

import mysql.connector
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP

load_dotenv(Path(__file__).with_name(".env"))

mcp = FastMCP("LostLink MCP Server")


def get_connection():
    return mysql.connector.connect(
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", "3306")),
        user=os.getenv("DB_USER", "root"),
        password=os.getenv("DB_PASSWORD", ""),
        database=os.getenv("DB_NAME", "lostlink_db")
    )


def clean_record(record):
    if record and record.get("created_at"):
        record["created_at"] = str(record["created_at"])
    return record


@mcp.tool()
def search_items(query: str, item_type: str = "all", limit: int = 10) -> list:
    """
    Search open LostLink items by name or description.
    item_type must be all, lost or found.
    """
    item_type = item_type.lower().strip()

    if item_type not in ("all", "lost", "found"):
        return [{"error": "Choose all, lost or found."}]

    limit = max(1, min(int(limit), 20))
    words = query.strip()

    if not words:
        return [{"error": "Please provide a search query."}]

    connection = get_connection()

    try:
        cursor = connection.cursor(dictionary=True)

        sql = """
            SELECT item_id, item_name, description, category,
                   brand, color, location, item_type,
                   item_status, created_at
            FROM items
            WHERE item_status = 'open'
              AND (
                  item_name LIKE %s
                  OR description LIKE %s
                  OR category LIKE %s
                  OR brand LIKE %s
                  OR color LIKE %s
                  OR location LIKE %s
              )
        """

        search_value = f"%{words}%"
        params = [search_value] * 6

        if item_type != "all":
            sql += " AND item_type = %s"
            params.append(item_type)

        sql += " ORDER BY created_at DESC LIMIT %s"
        params.append(limit)

        cursor.execute(sql, tuple(params))
        results = [clean_record(row) for row in cursor.fetchall()]

        return results if results else [
            {"message": "No matching open items found."}
        ]

    finally:
        cursor.close()
        connection.close()


@mcp.tool()
def get_item_details(item_id: int) -> dict:
    """Get the details of a LostLink item using its ID."""

    connection = get_connection()

    try:
        cursor = connection.cursor(dictionary=True)

        cursor.execute("""
            SELECT item_id, item_name, description, category,
                   brand, color, location, item_type,
                   item_status, created_at
            FROM items
            WHERE item_id = %s
        """, (item_id,))

        result = cursor.fetchone()

        if not result:
            return {"error": "Item not found."}

        return clean_record(result)

    finally:
        cursor.close()
        connection.close()


@mcp.tool()
def find_possible_matches(item_id: int, limit: int = 5) -> list:
    """
    Find possible matching lost/found reports.
    Compares category, brand, color, location and description.
    Returns suggestions, not confirmed matches.
    """

    limit = max(1, min(int(limit), 10))
    connection = get_connection()

    try:
        cursor = connection.cursor(dictionary=True)

        cursor.execute("""
            SELECT item_id, item_name, description, category,
                   brand, color, location, item_type, item_status
            FROM items
            WHERE item_id = %s
        """, (item_id,))

        source = cursor.fetchone()

        if not source:
            return [{"error": "Source item not found."}]

        opposite_type = (
            "found" if source["item_type"] == "lost" else "lost"
        )

        cursor.execute("""
            SELECT item_id, item_name, description, category,
                   brand, color, location, item_type, item_status
            FROM items
            WHERE item_type = %s
              AND item_status = 'open'
              AND item_id != %s
            LIMIT 100
        """, (opposite_type, item_id))

        candidates = cursor.fetchall()

        fields = ["category", "brand", "color", "location"]
        source_description = set(
            re.findall(r"\w+", (source.get("description") or "").lower())
        )

        matches = []

        for candidate in candidates:
            score = 0
            reasons = []

            for field in fields:
                a = (source.get(field) or "").strip().lower()
                b = (candidate.get(field) or "").strip().lower()

                if a and b and a == b:
                    score += 20
                    reasons.append(field + " matches")

            candidate_description = set(
                re.findall(
                    r"\w+",
                    (candidate.get("description") or "").lower()
                )
            )

            common_words = source_description & candidate_description
            common_words -= {"the", "and", "with", "for", "from", "this"}

            if common_words:
                score += min(20, len(common_words) * 4)
                reasons.append("description shares keywords")

            if score > 0:
                candidate["match_score"] = min(score, 100)
                candidate["match_reasons"] = reasons
                matches.append(candidate)

        matches.sort(
            key=lambda item: item["match_score"],
            reverse=True
        )

        return matches[:limit] if matches else [
            {"message": "No possible matches found yet."}
        ]

    finally:
        cursor.close()
        connection.close()


if __name__ == "__main__":
    mcp.run(transport="stdio")
