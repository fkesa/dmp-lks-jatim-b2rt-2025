from pydantic_settings import BaseSettings

class Config(BaseSettings):
    DB_HOST: str = "localhost"
    DB_PORT: int = 5432
    DB_USER: str = "todo"
    DB_PASSWORD: str = "todo"
    DB_NAME: str = "todo"
    JWT_SECRET_KEY: str = "todo"
    JWT_ALGORITHM: str = "HS256"

CONFIG = Config()
DATABASE_URL = f"postgresql://{CONFIG.DB_USER}:{CONFIG.DB_PASSWORD}@{CONFIG.DB_HOST}/{CONFIG.DB_NAME}"