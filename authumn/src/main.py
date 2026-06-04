from config import CONFIG
from database import get_db
from datetime import datetime, timedelta
from fastapi import FastAPI, APIRouter, Depends, status, HTTPException
from passlib.context import CryptContext
from sqlalchemy.orm import Session
import jwt
import schema

app = FastAPI()

# adapted from: https://medium.com/@chnarsimha986/fastapi-login-logout-changepassword-4c12e92d41e2
password_context = CryptContext(schemes=["bcrypt"], deprecated="auto")

def verify_password(plain_password: str, hashed_password: str):
    return password_context.verify(plain_password, hashed_password)

def get_hashed_password(password: str):
    return password_context.hash(password)

def create_access_token(data: dict, expires_delta: timedelta = timedelta(hours=1)):
    to_encode = data.copy()
    expire = datetime.utcnow() + expires_delta
    to_encode.update({"exp": expire})
    encoded_jwt = jwt.encode(to_encode, CONFIG.JWT_SECRET_KEY, algorithm=CONFIG.JWT_ALGORITHM)
    return encoded_jwt

@app.post('/register', status_code=status.HTTP_201_CREATED)
def register_user(user:schema.RegisterUserRequest, db:Session = Depends(get_db)):
    schema.migrate(db)
    
    existing_user = db.query(schema.User).filter_by(username=user.username).first()
    if existing_user:
        raise HTTPException(status_code=400, detail="Username already registered")

    encrypted_password = get_hashed_password(user.password)
    new_user = schema.User(username=user.username, password=encrypted_password)
    db.add(new_user)
    db.commit()
    db.refresh(new_user)

    return {"success": "true"}

@app.post('/login', status_code=status.HTTP_200_OK)
def login(user:schema.LoginRequest, db:Session = Depends(get_db)):
    schema.migrate(db)
    
    db_user = db.query(schema.User).filter(schema.User.username == user.username).first()
    if not db_user:
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="Invalid credentials")
    if not verify_password(user.password, db_user.password):
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="Invalid credentials")
    
    access_token = create_access_token(data={"sub": user.username})
    return {"access_token": access_token, "token_type": "bearer"}

