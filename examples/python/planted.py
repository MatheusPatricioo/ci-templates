import sqlite3
import subprocess

from flask import request

from greeting import app


@app.get("/user")
def user() -> int:
    query = f"select * from users where name = '{request.args['name']}'"
    return str(sqlite3.connect(":memory:").execute(query).fetchall())


@app.get("/ping")
def ping() -> str:
    return subprocess.check_output("ping " + request.args["host"], shell=True, text=True)
