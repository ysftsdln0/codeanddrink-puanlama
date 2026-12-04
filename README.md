# Code and Drink puanlama

Takımlar diğer takımlara 1-5 puan verir.

## Docker

Takımlar etkinlik uygulamasındaki takım kodlarıyla girer. Önce aynı sunucudaki Code and Drink veritabanından takım listesini al:

    ./kodlari-al.sh

    ADMIN_KEY=<parola> docker compose up -d --build

Oylama: `http://<sunucu>:3200/` · Sonuçlar: `http://<sunucu>:3200/?admin=<parola>`
