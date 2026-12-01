
import asyncio
import sys
from pathlib import Path

from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

BASE = Path(__file__).resolve().parent


async def main():
    server = StdioServerParameters(
        command=sys.executable,
        args=[str(BASE / "server.py")],
        cwd=str(BASE)
    )

    print("Connecting to LostLink MCP...")

    try:
        async with stdio_client(server) as (read, write):
            async with ClientSession(read, write) as session:
                await session.initialize()

                print("MCP connected!")
                print("Searching for a black wallet...")

                result = await session.call_tool(
                    "search_items",
                    arguments={
"query": "iphone",                        "item_type": "all",
                        "limit": 10
                    }
                )

                print("\nSEARCH RESULTS:\n")

                for item in result.content:
                    if hasattr(item, "text"):
                        print(item.text)

                if result.isError:
                    print("\nSearch returned an error.")

    except Exception as error:
        print("MCP error:", error)


if __name__ == "__main__":
    asyncio.run(main())
