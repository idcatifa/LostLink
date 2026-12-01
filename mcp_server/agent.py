
import asyncio
import os
import re
import sys
from pathlib import Path

from dotenv import load_dotenv
from openai import AsyncOpenAI

from agents import (
    Agent,
    Runner,
    OpenAIChatCompletionsModel,
    set_tracing_disabled
)

from agents.mcp import MCPServerStdio
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client


# ----------------------------------
# CONFIGURATION
# ----------------------------------

BASE = Path(__file__).resolve().parent
load_dotenv(BASE / ".env")

GEMINI_API_KEY = os.getenv("GEMINI_API_KEY")

set_tracing_disabled(disabled=True)


# ----------------------------------
# SEARCH QUERY CLEANING
# ----------------------------------

def extract_search_query(question):

    query = question.strip()

    query = re.sub(
        r"^(?:i\s+)?(?:lost|found)\s+",
        "",
        query,
        flags=re.IGNORECASE
    )

    query = re.sub(
        r"^(?:can you\s+)?(?:please\s+)?(?:search for|find)\s+",
        "",
        query,
        flags=re.IGNORECASE
    )

    query = re.sub(
        r"^(?:a|an|the)\s+",
        "",
        query,
        flags=re.IGNORECASE
    )

    query = re.split(r"[.!?]", query)[0].strip()

    return query


# ----------------------------------
# DIRECT MCP DATABASE FALLBACK
# ----------------------------------

async def direct_mcp_search(question):

    query = extract_search_query(question)

    print("\nGemini unavailable.")
    print("Switching to direct database search...")
    print("Searching for:", query)

    if not query:
        print("Please provide an item name to search.")
        return

    server = StdioServerParameters(
        command=sys.executable,
        args=[str(BASE / "server.py")],
        cwd=str(BASE)
    )

    async with stdio_client(server) as (read, write):

        async with ClientSession(read, write) as session:

            await session.initialize()

            result = await session.call_tool(
                "search_items",
                arguments={
                    "query": query,
                    "item_type": "all",
                    "limit": 10
                }
            )

            print("\nLostLink database results:\n")

            if result.isError:
                print("Database search returned an error.")
                return

            for item in result.content:

                if hasattr(item, "text"):
                    print(item.text)


# ----------------------------------
# MAIN AI AGENT
# ----------------------------------

async def main():

    if not GEMINI_API_KEY:

        print("Gemini API key missing.")
        print("Please check your .env file.")

        return

    client = AsyncOpenAI(
        api_key=GEMINI_API_KEY,
        base_url="https://generativelanguage.googleapis.com/v1beta/openai/",
        timeout=20.0,
        max_retries=0
    )

    model = OpenAIChatCompletionsModel(
        model="gemini-3.8-flash",
        openai_client=client
    )

    params = {
        "command": sys.executable,
        "args": [str(BASE / "server.py")],
        "cwd": str(BASE)
    }

    print("Connecting to LostLink MCP...")

    try:

        async with MCPServerStdio(
            name="LostLink MCP",
            params=params
        ) as mcp_server:

            agent = Agent(
                name="LostLink AI Assistant",

                model=model,

                instructions="""
                You are the AI assistant for LostLink,
                a university lost-and-found system.

                Help students find lost and found items.

                Use the available MCP tools:

                1. search_items
                2. get_item_details
                3. find_possible_matches

                Never invent search results.

                Explain possible matches clearly.

                Never reveal private student information.

                Be friendly, helpful and concise.
                """,

                mcp_servers=[mcp_server]
            )

            print("\nLostLink AI is ready!")
            print("Powered by Google Gemini + MCP")
            print("Database fallback enabled.")
            print("Type exit to stop.\n")

            while True:

                question = input("You: ").strip()

                if question.lower() in ["exit", "quit"]:

                    print("LostLink AI stopped.")
                    break

                if not question:
                    continue

                try:

                    result = await asyncio.wait_for(
                        Runner.run(agent, question),
                        timeout=25
                    )

                    print(
                        "\nLostLink AI:",
                        result.final_output,
                        "\n"
                    )

                except Exception as error:

                    print(
                        "\nGemini unavailable:",
                        str(error)[:200]
                    )

                    try:

                        await direct_mcp_search(question)

                    except Exception as fallback_error:

                        print(
                            "\nDatabase fallback error:",
                            str(fallback_error)[:200]
                        )

                    print()

    finally:

        await client.close()


# ----------------------------------
# START APPLICATION
# ----------------------------------

if __name__ == "__main__":

    try:

        asyncio.run(main())

    except KeyboardInterrupt:

        print("\nLostLink AI stopped.")
