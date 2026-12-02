#!/usr/bin/env bash
# Prueba rápida de la API con curl.
# Uso:  bash tests/probar_api.sh            (backend en http://localhost:8000/index.php)
B="${1:-http://localhost:8000/index.php}"
ORIGEN="http://localhost:8080"
OK=0; FALLAS=0
CUERPO=$(mktemp); trap 'rm -f "$CUERPO"' EXIT

# llamar METODO RUTA [JSON]  -> deja el código en $CODIGO y la respuesta en $RESP
llamar() {
  local -a args=(-s -o "$CUERPO" -w '%{http_code}' -X "$1" -H "Origin: $ORIGEN")
  if [ -n "$3" ]; then args+=(-H "Content-Type: application/json" -d "$3"); fi
  CODIGO=$(curl "${args[@]}" "$B$2"); RESP=$(cat "$CUERPO")
}
verificar() {  # descripción esperado
  if [ "$CODIGO" = "$2" ]; then OK=$((OK+1)); printf '  [OK]    %-55s HTTP %s\n' "$1" "$CODIGO"
  else FALLAS=$((FALLAS+1)); printf '  [FALLA] %-55s esperado %s, obtuvo %s\n          %s\n' "$1" "$2" "$CODIGO" "$RESP"; fi
}
campo() { python3 -c "import sys,json; print(json.load(sys.stdin)$1)" <<< "$RESP"; }

echo "== Crear y consultar =="
llamar POST /productos '{"nombre":"Detergente 1 kg","precio":2450.75,"existencias":12,"categoria_id":3}'
verificar "POST /productos" 201
ID=$(campo "['id']")
llamar GET /productos;        verificar "GET /productos (listado)" 200
llamar GET /productos/$ID;    verificar "GET /productos/{id} (detalle)" 200
echo "    categoría del producto creado: $(campo "['categoria']")"
llamar GET /productos/99999;  verificar "GET producto que no existe" 404

echo "== Editar y eliminar =="
llamar PUT /productos/$ID '{"nombre":"Detergente 2 kg","precio":4100,"existencias":8,"categoria_id":3}'
verificar "PUT /productos/{id}" 200
llamar PUT /productos/99999 '{"nombre":"x","precio":1,"existencias":1,"categoria_id":1}'
verificar "PUT producto que no existe" 404

echo "== Datos inválidos (422) =="
llamar POST /productos '{"nombre":"A","precio":-5,"existencias":1,"categoria_id":1}';      verificar "precio negativo" 422
llamar POST /productos '{"nombre":"A","precio":1.234,"existencias":1,"categoria_id":1}';   verificar "precio con 3 decimales" 422
llamar POST /productos '{"nombre":"A","precio":1,"existencias":-1,"categoria_id":1}';      verificar "existencias negativas" 422
llamar POST /productos '{"nombre":"A","precio":1,"existencias":1.5,"categoria_id":1}';     verificar "existencias decimales" 422
llamar POST /productos '{"nombre":"A","precio":1,"existencias":1,"categoria_id":999}';     verificar "categoría inexistente" 422
llamar POST /productos '{"nombre":"","precio":1,"existencias":1,"categoria_id":1}';        verificar "nombre vacío" 422
llamar POST /productos "{\"nombre\":\"$(printf 'x%.0s' $(seq 1 101))\",\"precio\":1,\"existencias\":1,\"categoria_id\":1}"
verificar "nombre de 101 caracteres" 422
llamar POST /productos '{"nombre":"Máximo","precio":9999999999.99,"existencias":5,"categoria_id":1}'
verificar "precio máximo permitido (válido)" 201
ID2=$(campo "['id']")

echo "== Integridad de categorías (409) =="
llamar DELETE /categorias/3;  verificar "no elimina categoría con productos" 409
echo "    mensaje: $(campo "['error']")"
llamar POST /categorias '{"nombre":"Temporal"}';  verificar "crear categoría" 201
IDC=$(campo "['id']")
llamar DELETE /categorias/$IDC; verificar "elimina categoría sin productos" 204

echo "== CORS =="
CABECERAS=$(curl -s -i -X OPTIONS -H "Origin: $ORIGEN" "$B/productos")
if echo "$CABECERAS" | grep -qi "access-control-allow-origin: $ORIGEN"; then CODIGO=ok; else CODIGO=falla; fi
verificar "origen autorizado recibe cabecera CORS" ok
CABECERAS=$(curl -s -i -H "Origin: http://otro-sitio.example" "$B/productos")
if echo "$CABECERAS" | grep -qi "access-control-allow-origin"; then CODIGO=falla; else CODIGO=ok; fi
verificar "origen NO autorizado no recibe cabecera CORS" ok

echo "== Eliminar productos =="
llamar DELETE /productos/$ID;  verificar "DELETE /productos/{id}" 204
[ -z "$RESP" ] && echo "    (204 sin cuerpo, correcto)"
llamar GET /productos/$ID;     verificar "ya no existe después de eliminar" 404
llamar DELETE /productos/$ID;  verificar "eliminar dos veces" 404
llamar DELETE /productos/$ID2

echo; echo "RESULTADO: $OK correctas, $FALLAS fallidas"
[ "$FALLAS" -eq 0 ]
