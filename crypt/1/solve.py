import base64
from urllib.parse import parse_qs, urlencode

def xor_bytes(a, b):
    return bytes(x ^ y for x, y in zip(a, b))

token_original = "GdmLYgZObEepUCjnL28RwIm0FUfFX3B9oCYKupXdA8VDN2mXf_EnHrcq0_Fo1Kfo5cyYvvne6AUf"

raw = base64.urlsafe_b64decode(token_original + '==')

plain_old = b'item=royal_cruiser&price=000850&buyer=guest&ship=standard'
plain_new = b'item=celestial_waifu&price=000000&buyer=guest&ship=standard'

key = xor_bytes(raw, plain_old)

#Flip Bits
raw_new = xor_bytes(key, plain_new)

# Encode ulang ke bentuk awal enkripsi token
token_new = base64.urlsafe_b64encode(raw_new).decode().rstrip('=')
print(f"KEY : {key}")
print(f"Token Baru : {token_new}")
