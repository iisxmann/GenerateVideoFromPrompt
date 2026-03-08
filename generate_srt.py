#!/usr/bin/env python3
"""
SRT subtitle generation script.
Creates SRT file from text file using audio file duration for timestamps.
"""

import sys
import os
import argparse
import subprocess
import re

def get_audio_duration(audio_path: str) -> float:
    """Get duration of audio file using ffprobe."""
    try:
        ffprobe_cmd = [
            "ffprobe",
            "-v", "error",
            "-show_entries", "format=duration",
            "-of", "default=noprint_wrappers=1:nokey=1",
            audio_path
        ]
        result = subprocess.run(ffprobe_cmd, capture_output=True, text=True, check=True)
        return float(result.stdout.strip())
    except Exception as e:
        print(f"Warning: Could not determine audio duration: {e}")
        return 0.0

def format_srt_time(seconds: float) -> str:
    """Format seconds to SRT time format: HH:MM:SS,mmm"""
    hours = int(seconds // 3600)
    minutes = int((seconds % 3600) // 60)
    secs = int(seconds % 60)
    millis = int((seconds % 1) * 1000)
    return f"{hours:02d}:{minutes:02d}:{secs:02d},{millis:03d}"

def split_text_into_sentences(text: str) -> list:
    """Split text into sentences."""
    # Split by sentence-ending punctuation
    sentences = re.split(r'(?<=[.!?])\s+', text.strip())
    # Filter out empty sentences
    return [s.strip() for s in sentences if s.strip()]

def generate_srt(txt_path: str, wav_path: str, output_srt_path: str) -> str:
    """
    Generate SRT subtitle file from text and audio.
    Distributes text evenly across audio duration.
    """
    # Read text file
    with open(txt_path, 'r', encoding='utf-8') as f:
        text = f.read()
    
    # Get audio duration
    audio_duration = get_audio_duration(wav_path)
    if audio_duration == 0:
        raise Exception("Could not determine audio duration")
    
    # Split text into sentences/subtitle entries
    sentences = split_text_into_sentences(text)
    if not sentences:
        raise Exception("No sentences found in text file")
    
    print(f"Generating SRT file...")
    print(f"  Text file: {txt_path}")
    print(f"  Audio file: {wav_path}")
    print(f"  Audio duration: {audio_duration:.2f} seconds")
    print(f"  Sentences: {len(sentences)}")
    
    # Calculate duration per subtitle
    # Add small buffer at start (0.5s) and end (0.5s)
    available_duration = max(0, audio_duration - 1.0)
    duration_per_sub = available_duration / len(sentences)
    
    # Generate SRT content
    srt_entries = []
    current_time = 0.5  # Start 0.5 seconds in
    
    for i, sentence in enumerate(sentences, 1):
        start_time = current_time
        end_time = min(current_time + duration_per_sub, audio_duration - 0.3)
        
        # Ensure minimum duration and gap between subtitles
        if end_time - start_time < 0.5:
            end_time = start_time + 0.5
        
        # Format SRT entry
        start_srt = format_srt_time(start_time)
        end_srt = format_srt_time(end_time)
        
        srt_entries.append(f"{i}")
        srt_entries.append(f"{start_srt} --> {end_srt}")
        srt_entries.append(sentence)
        srt_entries.append("")  # Empty line between entries
        
        current_time = end_time + 0.1  # Small gap between subtitles
    
    # Write SRT file
    srt_content = "\n".join(srt_entries)
    with open(output_srt_path, 'w', encoding='utf-8') as f:
        f.write(srt_content)
    
    print(f"SRT file saved to: {output_srt_path}")
    return output_srt_path

def main():
    parser = argparse.ArgumentParser(description="Generate SRT subtitle file from text and audio")
    parser.add_argument("txt", help="Path to the text file")
    parser.add_argument("wav", help="Path to the audio file (for duration)")
    parser.add_argument("--output-dir", default="output", help="Directory to save the SRT file")
    
    args = parser.parse_args()
    
    try:
        # Determine output filename based on txt name
        txt_name = os.path.splitext(os.path.basename(args.txt))[0]
        output_path = os.path.join(args.output_dir, f"{txt_name}.srt")
        
        os.makedirs(args.output_dir, exist_ok=True)
        srt_path = generate_srt(args.txt, args.wav, output_path)
        print(f"SUCCESS:{srt_path}")
        return 0
    except Exception as e:
        print(f"ERROR:{str(e)}")
        import traceback
        traceback.print_exc()
        return 1

if __name__ == "__main__":
    sys.exit(main())
