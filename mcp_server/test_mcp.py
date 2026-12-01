import asyncio
import sys
from pathlib import Path

import mysql.connector
from dotenv import load_dotenv
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

BASE = Path(__file__).parent
load_dotenv(BASE / ".env")


async def main():
    print("\n1. Starting LostLink MCP server...")

    params = StdioServerParameters(
        command=sys.executable,
        args=[str(BASE / "server.py")]
    )

    async with stdio_client(params) as (read_stream, write_stream):
        async with ClientSession(read_stream, write_stream) as session:
            await session.initialize()

            print("\n2. Checking available MCP tools...")
            tools = await session.list_tools()

            for tool in tools.tools:
                print(" -", tool.name, ":", tool.description)

            print("\n3. Testing item search...")
            search = await session.call_tool(
                "search_items",
                {"query": "a", "item_type": "all", "limit": 5}
            )
            print(search.content)

            print("\n4. Finding an existing item ID...")
            connection = mysql.connector.connect(
                host="localhost",
                port=3306,
                user="root",
                password="",
                database="lostlink_db"
            )

            cursor = connection.cursor()
            cursor.execute(
                "SELECT item_id FROM items ORDER BY item_id LIMIT 1"
            )
            row = cursor.fetchone()
            cursor.close()
            connection.close()

            if row:
                item_id = row[0]

                print("\n5. Testing item details...")
                details = await session.call_tool(
                    "get_item_details",
                    {"item_id": item_id}
                )
                print(details.content)

                print("\n6. Testing possible matches...")
                matches = await session.call_tool(
                    "find_possible_matches",
                    {"item_id": item_id, "limit": 5}
                )
                print(matches.content)
            else:
                print("No items available for detail/match tests.")

            print("\nALL MCP TOOL TESTS FINISHED!")


if __name__ == "__main__":
    asyncio.run(main())
