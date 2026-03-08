# AI Asset & Video Generator

A powerful PHP and Python-based CLI application to generate images, speech, music, and complete MP4 videos with hard-burned subtitles using local AI models.

## Features

- **Image Generation**: Uses `aMUSEd-256` local model.
- **Text-to-Speech**: Uses `Piper` TTS with local ONNX models.
- **Music Generation**: Uses `MusicGen-small` local model via Transformers.
- **SRT Generation**: Automatically creates subtitles based on speech duration.
- **Video Composition**: Combines image, speech, music, and subtitles into an MP4 file using `ffmpeg`.
- **Automated Workflow**: A single command to run the entire pipeline and package the results into a `.tar.gz` file.
- **File Management**: Built-in utility to clean up generated assets.

## Prerequisites

- PHP 8.x
- Python 3.10+
- FFmpeg (with `ffprobe`)
- Local models located in:
  - `/opt/models/hub/models--amused--amused-256`
  - `/opt/models/hub/models--facebook--musicgen-small`
  - `/opt/piper/models/en_US-lessac-medium.onnx`

## Installation

1. Clone the repository.
2. Install Python dependencies:
   ```bash
   pip install torch diffusers transformers pillow scipy
   ```

## Usage

Run the main CLI tool:

```bash
php php/generate.php
```

### Menu Options:

1. **Generate Image**: Enter a prompt to create a PNG image.
2. **Generate Speech**: Enter a title and text to create a WAV audio file and a TXT transcript.
3. **Generate Music**: Enter a topic and duration to create background music.
4. **Create Video**: Manually select an image, speech file, optional music, and optional subtitles to create an MP4.
5. **Generate SRT Subtitles**: Select a TXT file to generate a timed SRT file based on its corresponding WAV file.
6. **Automated Workflow**: The "One-Click" solution. Provide all prompts upfront, and the system will:
   - Generate Image
   - Generate Speech
   - Generate Music
   - Generate SRT
   - Create Video (MP4)
   - Package all assets into a `.tar.gz` archive.
7. **Manage Files**: List and delete generated assets (filters out script files).
8. **Exit**: Close the application.

## Output

All generated assets are stored in the `output/` directory.
