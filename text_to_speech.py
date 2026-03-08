#!/usr/bin/env python3
"""
Text-to-speech script using Piper.
"""

import sys
import os
import subprocess
import argparse

def generate_speech(text: str, title: str, output_dir: str = "output") -> str:
    """
    Convert text to speech using Piper and save as wav file.
    Also saves the text to a txt file.
    """
    os.makedirs(output_dir, exist_ok=True)
    
    # Save text file
    txt_path = os.path.join(output_dir, f"{title}.txt")
    with open(txt_path, "w") as f:
        f.write(text)
    print(f"Text saved to: {txt_path}")
    
    # Prepare Piper paths
    model_path = "/opt/piper/models/en_US-lessac-medium.onnx"
    output_wav = os.path.join(output_dir, f"{title}.wav")
    
    # Run Piper command
    # echo "text" | piper --model model.onnx --output_file output.wav
    try:
        command = [
            "piper",
            "--model", model_path,
            "--output_file", output_wav
        ]
        
        process = subprocess.Popen(
            command,
            stdin=subprocess.PIPE,
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE,
            text=True
        )
        
        stdout, stderr = process.communicate(input=text)
        
        if process.returncode == 0:
            print(f"Speech saved to: {output_wav}")
            return output_wav
        else:
            raise Exception(f"Piper error: {stderr}")
            
    except Exception as e:
        raise Exception(f"Failed to run Piper: {str(e)}")

def main():
    parser = argparse.ArgumentParser(description="Convert text to speech using Piper")
    parser.add_argument("title", help="Title for the output files")
    parser.add_argument("text", help="Text to convert to speech")
    parser.add_argument("--output-dir", default="output", help="Directory to save files")
    
    args = parser.parse_args()
    
    try:
        wav_path = generate_speech(args.text, args.title, args.output_dir)
        print(f"SUCCESS:{wav_path}")
        return 0
    except Exception as e:
        print(f"ERROR:{str(e)}")
        return 1

if __name__ == "__main__":
    sys.exit(main())
