#!/usr/bin/env python3
"""
Image generation script using aMUSEd-256 model.
Takes a prompt as input and generates an image.
"""

import sys
import os
import argparse
from datetime import datetime

try:
    import torch
    from diffusers import AmusedPipeline
    from PIL import Image
except ImportError as e:
    print(f"Error: Required library not installed: {e}")
    print("Please install: pip install torch diffusers pillow")
    sys.exit(1)


def generate_image(prompt: str, output_dir: str = "output") -> str:
    """
    Generate an image using aMUSEd-256 based on the given prompt.
    
    Args:
        prompt: Text description of the image to generate
        output_dir: Directory to save the generated image
    
    Returns:
        Path to the generated image file
    """
    print(f"Loading local aMUSEd-256 model...")
    
    # Path to local model based on the search
    local_model_path = "/opt/models/hub/models--amused--amused-256/snapshots/09b6259bf96dbe6d70a852b70812420fe02df55e"
    
    # Load the aMUSEd-256 model from local path
    pipe = AmusedPipeline.from_pretrained(
        local_model_path,
        torch_dtype=torch.float32,
        local_files_only=True
    )
    
    # Use CPU if CUDA is not available
    device = "cuda" if torch.cuda.is_available() else "cpu"
    pipe = pipe.to(device)
    
    print(f"Generating image for prompt: '{prompt}'")
    print(f"Using device: {device}")
    
    # Generate the image
    image = pipe(prompt, num_inference_steps=12, guidance_scale=3.0).images[0]
    
    # Create output directory if it doesn't exist
    os.makedirs(output_dir, exist_ok=True)
    
    # Generate unique filename based on timestamp
    timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
    safe_prompt = "".join(c for c in prompt[:30] if c.isalnum() or c in (' ', '-', '_')).rstrip()
    safe_prompt = safe_prompt.replace(' ', '_')
    filename = f"generated_{timestamp}_{safe_prompt}.png"
    output_path = os.path.join(output_dir, filename)
    
    # Save the image
    image.save(output_path)
    print(f"Image saved to: {output_path}")
    
    return output_path


def main():
    parser = argparse.ArgumentParser(description="Generate image from prompt using aMUSEd-256")
    parser.add_argument("prompt", help="Text prompt describing the image to generate")
    parser.add_argument("--output-dir", default="output", help="Directory to save the image (default: output)")
    
    args = parser.parse_args()
    
    try:
        output_path = generate_image(args.prompt, args.output_dir)
        print(f"SUCCESS:{output_path}")
        return 0
    except Exception as e:
        print(f"ERROR:{str(e)}")
        return 1


if __name__ == "__main__":
    sys.exit(main())
