<style>
.nc-foot {
  background: #0c1017;
  color: #bdc6d4;
  font-size: 15px;
  line-height: 1.45;
  text-align: left;
  overflow-wrap: anywhere;
}
.nc-foot .container { max-width: 1240px; margin: auto; padding: 0 24px; box-sizing: border-box; }
.nc-columns { display: grid; grid-template-columns: 1fr 1.26fr 1.2fr 1fr; gap: 32px; padding: 44px 0 36px; }
.nc-columns > div { display: flex; flex-direction: column; align-items: flex-start; gap: 9px; min-width: 0; }
.nc-foot strong { color: white; font-size: 19px; margin-bottom: 8px; }
.nc-foot strong::after { content: ""; display: block; width: 30px; height: 2px; background: #e0443c; margin-top: 8px; }
.nc-foot b { margin-top: 6px; color: white; }
.nc-foot a { color: inherit; text-decoration: none; }
.nc-foot summary { cursor: pointer; }
.nc-foot a:hover, .nc-foot summary:hover { color: white; text-decoration: underline; }
.nc-foot img { display: block; margin-bottom: 12px; max-width: 100%; height: auto; }
.nc-socials { display: flex; gap: 8px; margin: 6px 0; }
.nc-social { display: grid; place-items: center; width: 36px; height: 36px; background: #202733; border-radius: 50%; }
.nc-social svg { width: 18px; height: 18px; fill: currentColor; display: block; }
.nc-foot .nc-book { background: #bd352e; border-radius: 9px; color: white; font-weight: 700; padding: 12px 16px; text-align: center; }
.nc-foot .nc-book:hover { background: #a82c25; text-decoration: none; }
.nc-bottom { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding: 20px 0; border-top: 1px solid #29303a; font-size: 14px; }
@media (max-width: 980px) {
  .nc-columns { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 580px) {
  .nc-columns { grid-template-columns: 1fr; gap: 24px; padding: 28px 0; }
  .nc-columns > div { gap: 12px; }
  .nc-columns > div:last-child { grid-row: 2; }
  .nc-bottom { flex-direction: column; padding-bottom: 88px; }
}
</style>
