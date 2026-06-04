from fastapi import FastAPI, File, UploadFile, Form, Request
from fastapi.responses import HTMLResponse
from fastapi.staticfiles import StaticFiles
from fastapi.templating import Jinja2Templates
from fastapi.responses import RedirectResponse
from starlette.status import HTTP_400_BAD_REQUEST
import uuid,os,re,base64, urllib.parse
from mako.template import Template
from mako.lookup import TemplateLookup
import html

app = FastAPI()
template_lookup = TemplateLookup(directories=["templates"])

UPLOAD_DIR = "static/memes"
os.makedirs(UPLOAD_DIR, exist_ok=True)

templates = Jinja2Templates(directory="templates")
app.mount("/static", StaticFiles(directory="static"), name="static")

ALLOWED_EXTENSIONS = {".png", ".jpg", ".jpeg"}

def is_image(image: str) -> bool:
    _, ext = os.path.splitext(image.lower())
    return ext in ALLOWED_EXTENSIONS

def secure_image(image: str) -> str:
    image = os.path.basename(image)
    image = re.sub(r"[^a-zA-Z0-9_.-]", "_", image)
    return f"{uuid.uuid4().hex}_{image}"

@app.get("/", response_class=HTMLResponse)
async def upload_form(request: Request):
    return templates.TemplateResponse("upload_form.html", {"request": request})

@app.post("/upload")
async def upload(file: UploadFile = File(...)):
    if not is_image(file.filename):
        return {"error": "Only image files allowed!"}

    safe_name = secure_image(file.filename)
    file_path = os.path.abspath(os.path.join(UPLOAD_DIR, safe_name))

    if not file_path.startswith(os.path.abspath(UPLOAD_DIR)):
        return HTMLResponse("Security violation", status_code=HTTP_400_BAD_REQUEST)

    with open(file_path, "wb") as f:
        content = await file.read()
        f.write(content)

    # Response to show image details
    response_html = f"""
    <html>
        <body>
            <h2>Image uploaded successfully!</h2>
            <p>Image: {safe_name}</p>
            <p>View URL: <a href="/view?image={safe_name}">/view?image={safe_name}</a></p>
            <script>
                setTimeout(function() {{
                    window.location.href = "/view?image={safe_name}";
                }}, 2000);  // Redirect after 3 seconds
            </script>
        </body>
    </html>
    """

    return HTMLResponse(content=response_html)

@app.get("/view", response_class=HTMLResponse)
async def view_image(request: Request, image: str):
    file_path = os.path.join("static/memes", image)
    try:
        with open(file_path, "rb") as f:
            content = f.read()
        return HTMLResponse(f"""
            <html>
            <body>
                <img src={file_path}/>
                <hr>
                <h2>Ease to export image in base64 form? We got you!</h2>
                <hr>
                <p>{base64.b64encode(content).decode()}<p>
                <a href="/">Upload another file</a>
            </body>
            </html>
        """)
    except FileNotFoundError:
        return HTMLResponse(f"<h2>Image is not recognized</h2>", status_code=404)
    except Exception as e:
        return HTMLResponse(f"<h2>Error reading, got: {e}</h2>", status_code=500)

@app.get("/new-tweet", response_class=HTMLResponse)
async def tweet_form():
    template = template_lookup.get_template("tweet_form.html")
    return HTMLResponse(template.render())

@app.post("/tweet", response_class=HTMLResponse)
async def create_tweet_meme(username: str = Form(...), content: str = Form(...)):
    template = template_lookup.get_template("tweet_meme.html")
    
    # Sanitasi input bukan sebagai template, tetapi sebagai plain text
    safe_username = html.escape(username)
    safe_content = html.escape(content)
    
    return HTMLResponse(template.render(username=safe_username, content=safe_content))
