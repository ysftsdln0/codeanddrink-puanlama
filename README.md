# Code and Drink puanlama

Takımlar diğer takımlara 1-5 puan verir.

## Docker

    ADMIN_KEY=<parola> docker compose up -d --build

Oylama: `http://<sunucu>:3200/` · Sonuçlar: `http://<sunucu>:3200/?admin=<parola>`

## PHP hosting

`index.php` dosyasını PHP açık bir klasöre koyun ve `ADMIN_KEY` ortam değişkenini tanımlayın.
