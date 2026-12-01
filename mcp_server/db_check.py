from pathlib import Path
import os
import mysql.connector
from dotenv import load_dotenv

load_dotenv(Path(__file__).with_name(".env"))

try:
    connection = mysql.connector.connect(
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", "3306")),
        user=os.getenv("DB_USER", "root"),
        password=os.getenv("DB_PASSWORD", ""),
        database=os.getenv("DB_NAME", "lostlink_db")
    )

    cursor = connection.cursor()
    cursor.execute("SELECT COUNT(*) FROM items")
    count = cursor.fetchone()[0]

    print("Database connection successful!")
    print("LostLink items:", count)

    cursor.close()
    connection.close()

except Exception as error:
    print("Database connection failed:", error)
