#!/usr/bin/env python3
"""
Video generation script that combines an image and audio into an MP4.
"""

import sys
import os
import argparse
import subprocess

def create_video(image_path: str, audio_path: str, output_path: str, music_path: str = None, srt_path: str = None) -> str:
    """
    Create an MP4 video from an image, audio file, optional background music,
    and optional subtitles (hard-burned) using ffmpeg.
    """
    if not os.path.exists(image_path):
        raise FileNotFoundError(f"Image not found: {image_path}")
    if not os.path.exists(audio_path):
        raise FileNotFoundError(f"Audio not found: {audio_path}")
    
    # Get audio duration using ffprobe
    try:
        ffprobe_cmd = [
            "ffprobe",
            "-v", "error",
            "-show_entries", "format=duration",
            "-of", "default=noprint_wrappers=1:nokey=1",
            audio_path
        ]
        result = subprocess.run(ffprobe_cmd, capture_output=True, text=True, check=True)
        duration = float(result.stdout.strip())
    except Exception as e:
        print(f"Warning: Could not determine audio duration: {e}")
        duration = 5.0  # Default to 5 seconds
    
    print(f"Creating video from image and audio...")
    print(f"  Image: {image_path}")
    print(f"  Main Audio: {audio_path}")
    if music_path:
        print(f"  Background Music: {music_path} (looped)")
    if srt_path:
        print(f"  Subtitles: {srt_path} (hard-burned)")
    print(f"  Duration: {duration:.2f} seconds")
    print(f"  Output: {output_path}")
    
    inputs = [
        "-loop", "1", "-i", image_path,
        "-i", audio_path
    ]
    
    if music_path:
        inputs.extend(["-stream_loop", "-1", "-i", music_path])

    # Build Filter Complex
    filters = []
    
    # Audio mixing
    if music_path:
        filters.append("[1:a]volume=1.0[a1];[2:a]volume=0.3[a2];[a1][a2]amix=inputs=2:duration=first[a]")
        audio_map = ["-map", "[a]"]
    else:
        audio_map = ["-map", "1:a"]

    # Video filtering (Subtitles)
    # Important: subtitles filter needs accurate path. 
    # ffmpeg subtitles filter is sensitive to colons in windows paths, but on linux it's fine.
    # However, we must escape single quotes in the path for the filter.
    if srt_path:
        escaped_srt_path = srt_path.replace("'", "'\\''")
        # Scale to a standard size if needed, but here we just apply subtitles
        # We use [0:v] as input to subtitles filter
        filters.append(f"[0:v]subtitles='{escaped_srt_path}':force_style='FontSize=24,PrimaryColour=&H00FFFFFF,OutlineColour=&H00000000,BorderStyle=1,Outline=1,Shadow=0,MarginV=20'[v]")
        video_map = ["-map", "[v]"]
    else:
        video_map = ["-map", "0:v"]

    ffmpeg_cmd = [
        "ffmpeg",
        "-y",
        *inputs
    ]
    
    if filters:
        ffmpeg_cmd.extend(["-filter_complex", ";".join(filters)])
        
    ffmpeg_cmd.extend([
        *video_map,
        *audio_map,
        "-c:v", "libx264",
        "-c:a", "aac",
        "-b:a", "192k",
        "-t", str(duration),
        "-pix_fmt", "yuv420p",
        output_path
    ])
    
    try:
        result = subprocess.run(ffmpeg_cmd, capture_output=True, text=True, check=True)
        print(f"Video created successfully!")
        return output_path
    except subprocess.CalledProcessError as e:
        raise Exception(f"ffmpeg failed: {e.stderr}")

def get_versioned_filename(base_path: str) -> str:
    """
    If file exists, return a versioned filename like file_v2.mp4
    """
    if not os.path.exists(base_path):
        return base_path
    
    # Split path into directory, name, and extension
    directory = os.path.dirname(base_path)
    filename = os.path.basename(base_path)
    name, ext = os.path.splitext(filename)
    
    # Find next available version number
    version = 2
    while True:
        versioned_path = os.path.join(directory, f"{name}_v{version}{ext}")
        if not os.path.exists(versioned_path):
            return versioned_path
        version += 1

def main():
    parser = argparse.ArgumentParser(description="Create MP4 video from image and audio")
    parser.add_argument("image", help="Path to the image file")
    parser.add_argument("audio", help="Path to the main audio file")
    parser.add_argument("--music", help="Path to the background music file")
    parser.add_argument("--srt", help="Path to the SRT subtitle file")
    parser.add_argument("--output-dir", default="output", help="Directory to save the video")
    parser.add_argument("--overwrite", action="store_true", help="Overwrite existing file")
    parser.add_argument("--version", action="store_true", help="Create versioned filename if exists")
    
    args = parser.parse_args()
    
    try:
        # Determine output filename based on image name
        image_name = os.path.splitext(os.path.basename(args.image))[0]
        output_path = os.path.join(args.output_dir, f"{image_name}.mp4")
        
        # Handle existing file
        if os.path.exists(output_path):
            if args.version:
                output_path = get_versioned_filename(output_path)
                print(f"Creating versioned file: {output_path}")
            elif not args.overwrite:
                print(f"Error: File already exists: {output_path}")
                print("Use --overwrite to overwrite or --version to create a versioned file.")
                return 1
        
        os.makedirs(args.output_dir, exist_ok=True)
        video_path = create_video(args.image, args.audio, output_path, args.music, args.srt)
        print(f"SUCCESS:{video_path}")
        return 0
    except Exception as e:
        print(f"ERROR:{str(e)}")
        import traceback
        traceback.print_exc()
        return 1



if __name__ == "__main__":
    sys.exit(main())
