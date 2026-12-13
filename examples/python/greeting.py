"""Smallest web app that exercises the python.yml workflow."""

from flask import Flask, Response, jsonify, request

app = Flask(__name__)


@app.get("/greeting")
def greeting() -> Response:
    name = request.args.get("name", "world")
    return jsonify(message=f"Hello, {name}!")
