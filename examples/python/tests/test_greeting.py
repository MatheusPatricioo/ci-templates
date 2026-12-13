from greeting import app


def test_it_greets_by_name() -> None:
    response = app.test_client().get("/greeting?name=Ana")

    assert response.status_code == 200
    assert response.get_json() == {"message": "Hello, Ana!"}
