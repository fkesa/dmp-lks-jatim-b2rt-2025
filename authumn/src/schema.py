from sqlalchemy import Column, Integer, String, text
from pydantic import BaseModel
from database import Base

class User(Base):
    __tablename__ = "users"
    id = Column(Integer, primary_key=True, index=True)
    username = Column(String, unique=True, index=True)
    password = Column(String)

class RegisterUserRequest(BaseModel):
    username: str
    password: str
    class Config:
        from_attributes = True

class LoginRequest(BaseModel):
    username: str
    password: str
    class Config:
        from_attributes = True


def migrate(db):
    db.execute(text("CREATE TABLE IF NOT EXISTS users(id SERIAL PRIMARY KEY, username VARCHAR(255) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL)"))
    db.commit()