from fastapi import FastAPI, Request

app = FastAPI()


@app.post("/api/hasil-klasifikasi")
async def terima(request: Request):
    data = await request.json()
    print("DITERIMA:", data)
    return {"status": "ok"}