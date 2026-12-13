FROM python:3.14-slim

WORKDIR /app

COPY requirements.txt ./
# The app does not need pip to run, and Trivy reports the old setuptools code bundled in it.
RUN pip install --no-cache-dir -r requirements.txt && pip uninstall --yes pip

COPY greeting.py ./

RUN useradd --no-create-home --shell /usr/sbin/nologin app
USER app

EXPOSE 8000
CMD ["waitress-serve", "--port=8000", "greeting:app"]
