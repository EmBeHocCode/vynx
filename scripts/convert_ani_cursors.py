#!/usr/bin/env python3
"""Convert the Windows ANI cursor set used by Vynx to animated WebP assets.

The browser UI uses an absolutely positioned image as the cursor because ANI is
not a portable web cursor format.  This script keeps the original animation
timing and exports the 48 px cursor layer from each multi-size ANI file.
"""

from __future__ import annotations

import argparse
import io
import json
import struct
from dataclasses import dataclass
from pathlib import Path
from typing import Iterator

from PIL import Image


ANI_STATE_FILES = {
    "normal": "01-normal-select_32-48-64.ani",
    "help": "02-help-select_32-48-64.ani",
    "progress": "03-working-in-background_32-48-64.ani",
    "wait": "04-busy_32-48-64.ani",
    "precision": "05-precision-select_32-48-64.ani",
    "text": "06-text-select_32-48-64.ani",
    "handwriting": "07-handwriting_32-48-64.ani",
    "unavailable": "08-unavailable_32-48-64.ani",
    "resize-y": "09-vertical-resize_32-48-64.ani",
    "resize-x": "10-horizontal-resize_32-48-64.ani",
    "resize-nwse": "11-diagonal-resize-1_32-48-64.ani",
    "resize-nesw": "12-diagonal-resize-2_32-48-64.ani",
    "move": "13-move_32-48-64.ani",
    "alternate": "14-alternate-select_32-48-64.ani",
    "link": "15-link-select_32-48-64.ani",
}


@dataclass(frozen=True)
class AniAnimation:
    frames: list[Image.Image]
    durations: list[int]
    hotspot: tuple[int, int]


def riff_chunks(data: bytes, start: int, end: int) -> Iterator[tuple[bytes, bytes]]:
    """Yield padded RIFF chunks contained in data[start:end]."""
    offset = start
    while offset + 8 <= end:
        chunk_id = data[offset : offset + 4]
        chunk_size = struct.unpack_from("<I", data, offset + 4)[0]
        payload_start = offset + 8
        payload_end = payload_start + chunk_size
        if payload_end > end:
            raise ValueError(f"Invalid RIFF chunk {chunk_id!r}: payload exceeds file")
        yield chunk_id, data[payload_start:payload_end]
        offset = payload_end + (chunk_size & 1)


def parse_cursor_frame(payload: bytes, target_size: int) -> tuple[Image.Image, tuple[int, int]]:
    """Decode the closest cursor image and preserve its hotspot."""
    if len(payload) < 22:
        raise ValueError("Cursor frame is too small")

    reserved, image_type, image_count = struct.unpack_from("<HHH", payload, 0)
    if reserved != 0 or image_type not in (1, 2) or image_count < 1:
        raise ValueError("Unsupported icon/cursor frame")

    entries: list[dict[str, int | bytes]] = []
    for index in range(image_count):
        entry_offset = 6 + (index * 16)
        entry = payload[entry_offset : entry_offset + 16]
        if len(entry) != 16:
            raise ValueError("Truncated icon directory")

        width = entry[0] or 256
        height = entry[1] or 256
        field_a, field_b, byte_size, image_offset = struct.unpack_from("<HHII", entry, 4)
        entries.append(
            {
                "raw": entry,
                "width": width,
                "height": height,
                "hotspot_x": field_a if image_type == 2 else 0,
                "hotspot_y": field_b if image_type == 2 else 0,
                "byte_size": byte_size,
                "image_offset": image_offset,
            }
        )

    selected = min(
        entries,
        key=lambda item: (
            abs(int(item["width"]) - target_size) + abs(int(item["height"]) - target_size),
            -int(item["width"]),
        ),
    )

    image_offset = int(selected["image_offset"])
    byte_size = int(selected["byte_size"])
    image_payload = payload[image_offset : image_offset + byte_size]
    if len(image_payload) != byte_size:
        raise ValueError("Truncated cursor bitmap")

    if image_payload.startswith(b"\x89PNG\r\n\x1a\n") or image_payload.startswith(b"RIFF"):
        image_source = image_payload
    else:
        raw_entry = bytearray(selected["raw"])
        struct.pack_into("<I", raw_entry, 12, 22)
        image_source = struct.pack("<HHH", 0, image_type, 1) + bytes(raw_entry) + image_payload

    with Image.open(io.BytesIO(image_source)) as decoded:
        frame = decoded.convert("RGBA")

    original_size = (int(selected["width"]), int(selected["height"]))
    hotspot = (int(selected["hotspot_x"]), int(selected["hotspot_y"]))
    if frame.size != (target_size, target_size):
        scale_x = target_size / max(1, original_size[0])
        scale_y = target_size / max(1, original_size[1])
        hotspot = (round(hotspot[0] * scale_x), round(hotspot[1] * scale_y))
        frame = frame.resize((target_size, target_size), Image.Resampling.LANCZOS)

    return frame, hotspot


def parse_ani(path: Path, target_size: int) -> AniAnimation:
    data = path.read_bytes()
    if len(data) < 12 or data[:4] != b"RIFF" or data[8:12] != b"ACON":
        raise ValueError(f"{path.name} is not a valid ANI file")

    riff_size = struct.unpack_from("<I", data, 4)[0]
    riff_end = min(len(data), 8 + riff_size)
    header: tuple[int, ...] | None = None
    rates: list[int] = []
    sequence: list[int] = []
    icon_payloads: list[bytes] = []

    for chunk_id, payload in riff_chunks(data, 12, riff_end):
        if chunk_id == b"anih":
            if len(payload) < 36:
                raise ValueError(f"{path.name} contains a truncated ANI header")
            header = struct.unpack_from("<9I", payload, 0)
        elif chunk_id == b"rate":
            rates = list(struct.unpack(f"<{len(payload) // 4}I", payload[: len(payload) // 4 * 4]))
        elif chunk_id == b"seq ":
            sequence = list(struct.unpack(f"<{len(payload) // 4}I", payload[: len(payload) // 4 * 4]))
        elif chunk_id == b"LIST" and payload[:4] == b"fram":
            for frame_id, frame_payload in riff_chunks(payload, 4, len(payload)):
                if frame_id == b"icon":
                    icon_payloads.append(frame_payload)

    if header is None or not icon_payloads:
        raise ValueError(f"{path.name} does not contain ANI cursor frames")

    _, frame_count, step_count, _, _, _, _, default_rate, _ = header
    decoded_frames: list[Image.Image] = []
    hotspots: list[tuple[int, int]] = []
    for payload in icon_payloads[:frame_count or None]:
        frame, hotspot = parse_cursor_frame(payload, target_size)
        decoded_frames.append(frame)
        hotspots.append(hotspot)

    if not decoded_frames:
        raise ValueError(f"{path.name} has no decodable frames")

    steps = step_count or len(decoded_frames)
    frame_order = sequence[:steps] if sequence else list(range(steps))
    frames = [decoded_frames[index % len(decoded_frames)] for index in frame_order]

    if rates:
        step_rates = [rates[index] if index < len(rates) else default_rate for index in range(steps)]
    else:
        step_rates = [default_rate or 6] * steps
    durations = [max(16, round(rate * 1000 / 60)) for rate in step_rates]

    hotspot = hotspots[0]
    return AniAnimation(frames=frames, durations=durations, hotspot=hotspot)


def convert_set(source_dir: Path, output_dir: Path, target_size: int) -> dict[str, dict[str, object]]:
    output_dir.mkdir(parents=True, exist_ok=True)
    manifest: dict[str, dict[str, object]] = {}

    for state, source_name in ANI_STATE_FILES.items():
        source_path = source_dir / source_name
        if not source_path.is_file():
            raise FileNotFoundError(source_path)

        animation = parse_ani(source_path, target_size)
        output_name = f"miku-{state}-cursor.webp"
        output_path = output_dir / output_name
        animation.frames[0].save(
            output_path,
            format="WEBP",
            save_all=True,
            append_images=animation.frames[1:],
            duration=animation.durations,
            loop=0,
            lossless=True,
            method=6,
        )
        with Image.open(output_path) as exported:
            exported_frames = getattr(exported, "n_frames", 1)
            exported_size = exported.size
        if exported_size != (target_size, target_size) or exported_frames < 2:
            raise ValueError(
                f"Invalid WebP output for {state}: size={exported_size}, frames={exported_frames}"
            )

        manifest[state] = {
            "file": output_name,
            "hotspot": list(animation.hotspot),
            "frames": exported_frames,
            "source_steps": len(animation.frames),
        }
        print(
            f"{state:12} -> {output_name:34} "
            f"frames={exported_frames:2}/{len(animation.frames):2} hotspot={animation.hotspot}"
        )

    manifest_path = output_dir / "cursor-manifest.json"
    manifest_path.write_text(
        json.dumps({"size": target_size, "states": manifest}, ensure_ascii=False, indent=2) + "\n",
        encoding="utf-8",
    )
    print(f"Manifest     -> {manifest_path.name}")
    return manifest


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("source_dir", type=Path)
    parser.add_argument("output_dir", type=Path)
    parser.add_argument("--size", type=int, default=48)
    args = parser.parse_args()
    convert_set(args.source_dir.resolve(), args.output_dir.resolve(), args.size)


if __name__ == "__main__":
    main()
