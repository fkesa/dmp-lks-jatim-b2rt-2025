FROM python:3.11-alpine
WORKDIR /app
COPY requirements.txt requirements.txt
RUN \
    apk add --no-cache postgresql-libs && \
    apk add --no-cache --virtual .build-deps gcc musl-dev postgresql-dev && \
    python3 -m pip install -r requirements.txt --no-cache-dir && \
    apk --purge del .build-deps
COPY *.py .
CMD uvicorn main:app --reload --host 0.0.0.0