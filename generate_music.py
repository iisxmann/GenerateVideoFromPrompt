#!/usr/bin/env python3
"""
Music generation script using MusicGen architecture.
Uses local MusicGen-small model.
"""

import sys
import os
import argparse
import torch
import scipy.io.wavfile
from transformers import AutoProcessor, MusicgenForConditionalGeneration

def generate_music(prompt: str, duration_seconds: int, title: str, output_dir: str = "output") -> str:
    """
    Generate music based on a topic/prompt and save as a wav file.
    """
    os.makedirs(output_dir, exist_ok=True)
    
    print(f"Loading local MusicGen-small model...")
    
    # Path to local model
    local_model_path = "/opt/models/hub/models--facebook--musicgen-small/snapshots/4c8334b02c6ec4e8664a91979669a501ec497792"
    
    # Load the MusicGen model and processor from local path
    processor = AutoProcessor.from_pretrained(local_model_path, local_files_only=True)
    model = MusicgenForConditionalGeneration.from_pretrained(local_model_path, local_files_only=True)
    
    # Use GPU if available
    device = "cuda" if torch.cuda.is_available() else "cpu"
    model = model.to(device)
    
    print(f"Generating music for topic: '{prompt}'")
    print(f"Duration: {duration_seconds} seconds")
    
    # Prepare inputs
    inputs = processor(
        text=[prompt],
        padding=True,
        return_tensors="pt",
    ).to(device)
    
    # Calculate max new tokens (roughly 50 tokens per second for MusicGen)
    max_new_tokens = int(duration_seconds * 50)
    
    # Generate audio
    audio_values = model.generate(**inputs, max_new_tokens=max_new_tokens)
    
    # Save the music
    output_wav = os.path.join(output_dir, f"{title}.wav")
    
    # audio_values is a tensor, we need to convert to numpy
    sampling_rate = model.config.audio_encoder.sampling_rate
    audio_data = audio_values[0, 0].cpu().numpy()
    scipy.io.wavfile.write(output_wav, rate=sampling_rate, data=audio_data)
    
    print(f"Music saved to: {output_wav}")
    return output_wav

def main():
    parser = argparse.ArgumentParser(description="Generate music from topic using MusicGen-small")
    parser.add_argument("topic", help="Topic or prompt for the music (e.g., Adventure, Scary)")
    parser.add_argument("duration", type=int, help="Duration in seconds")
    parser.add_argument("title", help="Title for the output wav file")
    parser.add_argument("--output-dir", default="output", help="Directory to save the music")
    
    args = parser.parse_args()
    
    try:
        wav_path = generate_music(args.topic, args.duration, args.title, args.output_dir)
        print(f"SUCCESS:{wav_path}")
        return 0
    except Exception as e:
        print(f"ERROR:{str(e)}")
        import traceback
        traceback.print_exc()
        return 1

if __name__ == "__main__":
    sys.exit(main())
