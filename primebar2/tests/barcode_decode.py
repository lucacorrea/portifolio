"""Independent optical decode of the actual JS SVG at 203 dpi (test-only tools)."""
import io, json, pathlib, random, subprocess
import cairosvg
from PIL import Image
from pyzbar.pyzbar import decode, ZBarSymbol
src = (pathlib.Path(__file__).resolve().parents[1] / 'assets/system.js').read_text()
code = src[src.index('const code128Widths='):src.index('function receiptHtml(')]
rng = random.Random(125)
tokens = ['0000000000000000','FFFFFFFFFFFFFFFF','0123456789ABCDEF','AABBCCDDEEFF1122','1234567890123456'] + [f'{rng.getrandbits(64):016X}' for _ in range(20)]
results = json.loads(subprocess.check_output(['node','-e',code+'\nconsole.log(JSON.stringify('+json.dumps(tokens)+'.map(t=>[receiptBarcode(t),barcodeDigits(t),receiptToken(barcodeDigits(t))])));'], text=True))
for token,(svg,digits,roundtrip) in zip(tokens,results):
    assert roundtrip == token and len(digits)==20 and int(digits)==int(token,16)
    for dpi in (203,300):
        png = cairosvg.svg2png(bytestring=svg.encode(), output_width=round(42.29*dpi/25.4), output_height=round(25*dpi/25.4))
        values=decode(Image.open(io.BytesIO(png)).convert('L'), symbols=[ZBarSymbol.CODE128])
        assert len(values)==1 and values[0].data.decode()==digits, (token,dpi,values)
print(f'{len(tokens)*2} leituras Code 128-C em imagens simuladas de 203 e 300 dpi, largura de 42,29 mm.')
