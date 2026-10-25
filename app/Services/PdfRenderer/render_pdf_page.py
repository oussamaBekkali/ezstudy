#!/usr/bin/env python3
"""
Server-side PDF page rasterizer using Google PDFium via pypdfium2.
Renders single pages to PNG/JPEG preserving orientation, fonts, and complex text shaping (e.g. Arabic RTL).
"""
import argparse
import json
import sys


def check_environment():
    try:
        import pypdfium2 as pdfium
        from PIL import Image
        print(json.dumps({"available": True, "engine": "pypdfium2"}))
        return 0
    except ImportError as e:
        sys.stderr.write(f"Missing dependency: {e}\n")
        return 1


def main():
    parser = argparse.ArgumentParser(description="PDF Page Rasterizer")
    parser.add_argument("--check", action="store_true", help="Check if required packages are installed")
    parser.add_argument("--pdf", help="Path to PDF document")
    parser.add_argument("--info", action="store_true", help="Return page count and metadata as JSON")
    parser.add_argument("--page", type=int, help="1-based page number to render")
    parser.add_argument("--output", help="Output path for rendered image")
    parser.add_argument("--scale", type=float, default=1.5, help="Resolution scale factor")
    parser.add_argument("--max-dim", type=int, default=2048, help="Max width or height in pixels")

    args = parser.parse_args()

    if args.check:
        sys.exit(check_environment())

    if not args.pdf:
        sys.stderr.write("Error: --pdf path is required\n")
        sys.exit(1)

    try:
        import pypdfium2 as pdfium
    except ImportError:
        sys.stderr.write("Error: pypdfium2 is not installed\n")
        sys.exit(2)

    try:
        pdf = pdfium.PdfDocument(args.pdf)
    except Exception as e:
        sys.stderr.write(f"Error opening PDF: {e}\n")
        sys.exit(3)

    page_count = len(pdf)

    if args.info:
        print(json.dumps({
            "page_count": page_count,
        }))
        sys.exit(0)

    if args.page is None or not args.output:
        sys.stderr.write("Error: Both --page and --output are required for rendering\n")
        sys.exit(1)

    if args.page < 1 or args.page > page_count:
        sys.stderr.write(f"Error: Page {args.page} is out of bounds (1..{page_count})\n")
        sys.exit(4)

    try:
        page = pdf[args.page - 1]
        image = page.render(scale=args.scale).to_pil()

        if max(image.size) > args.max_dim:
            image.thumbnail((args.max_dim, args.max_dim))

        if args.output.lower().endswith((".jpg", ".jpeg")) and image.mode in ("RGBA", "LA", "P"):
            image = image.convert("RGB")

        image.save(args.output, optimize=True)

        print(json.dumps({
            "success": True,
            "page": args.page,
            "width": image.width,
            "height": image.height,
            "path": args.output,
        }))
        sys.exit(0)
    except Exception as e:
        sys.stderr.write(f"Error rendering page {args.page}: {e}\n")
        sys.exit(5)


if __name__ == "__main__":
    main()
