#!/usr/bin/env php
<?php
/**
 * PHP CLI script to generate images from user prompts
 * Uses Python aMUSEd-256 library for image generation
 */

function askUser(string $question): string
{
    echo $question . " ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    fclose($handle);
    return trim($line);
}

function generateImage(string $prompt): array
{
    $pythonScript = __DIR__ . '/generate_image.py';
    $outputDir = __DIR__ . '/output';
    
    // Escape the prompt for shell safety
    $escapedPrompt = escapeshellarg($prompt);
    $escapedOutputDir = escapeshellarg($outputDir);
    
    $command = sprintf(
        'python3 %s %s --output-dir %s 2>&1',
        escapeshellarg($pythonScript),
        $escapedPrompt,
        $escapedOutputDir
    );
    
    echo "Generating image, please wait...\n";
    
    exec($command, $output, $returnCode);
    
    $fullOutput = implode("\n", $output);
    
    // Parse the result
    $imagePath = null;
    $error = null;
    
    foreach ($output as $line) {
        if (strpos($line, 'SUCCESS:') === 0) {
            $imagePath = substr($line, 8);
        } elseif (strpos($line, 'ERROR:') === 0) {
            $error = substr($line, 6);
        }
    }
    
    return [
        'success' => $returnCode === 0 && $imagePath !== null,
        'imagePath' => $imagePath,
        'error' => $error,
        'output' => $fullOutput,
        'returnCode' => $returnCode
    ];
}

function generateSpeech(string $title, string $text): array
{
    $pythonScript = __DIR__ . '/text_to_speech.py';
    $outputDir = __DIR__ . '/output';
    
    $command = sprintf(
        'python3 %s %s %s --output-dir %s 2>&1',
        escapeshellarg($pythonScript),
        escapeshellarg($title),
        escapeshellarg($text),
        escapeshellarg($outputDir)
    );
    
    echo "Generating speech, please wait...\n";
    
    exec($command, $output, $returnCode);
    
    $fullOutput = implode("\n", $output);
    $wavPath = null;
    $error = null;
    
    foreach ($output as $line) {
        if (strpos($line, 'SUCCESS:') === 0) {
            $wavPath = substr($line, 8);
        } elseif (strpos($line, 'ERROR:') === 0) {
            $error = substr($line, 6);
        }
    }
    
    return [
        'success' => $returnCode === 0 && $wavPath !== null,
        'wavPath' => $wavPath,
        'error' => $error,
        'output' => $fullOutput
    ];
}

function generateMusic(string $topic, int $seconds, string $title): array
{
    $pythonScript = __DIR__ . '/generate_music.py';
    $outputDir = __DIR__ . '/output';
    
    $command = sprintf(
        'python3 %s %s %d %s --output-dir %s 2>&1',
        escapeshellarg($pythonScript),
        escapeshellarg($topic),
        $seconds,
        escapeshellarg($title),
        escapeshellarg($outputDir)
    );
    
    echo "Generating music, please wait...\n";
    
    exec($command, $output, $returnCode);
    
    $fullOutput = implode("\n", $output);
    $wavPath = null;
    $error = null;
    
    foreach ($output as $line) {
        if (strpos($line, 'SUCCESS:') === 0) {
            $wavPath = substr($line, 8);
        } elseif (strpos($line, 'ERROR:') === 0) {
            $error = substr($line, 6);
        }
    }
    
    return [
        'success' => $returnCode === 0 && $wavPath !== null,
        'wavPath' => $wavPath,
        'error' => $error,
        'output' => $fullOutput
    ];
}

function handleImageGeneration(): void
{
    echo "\n--- Image Generation ---\n";
    $prompt = askUser("Enter prompt for the image:");
    if (empty($prompt)) {
        echo "Error: Prompt cannot be empty.\n";
        return;
    }
    
    $result = generateImage($prompt);
    if ($result['success']) {
        echo "\n✓ Image generated: {$result['imagePath']}\n";
    } else {
        echo "\n✗ Image generation failed.\n";
        if ($result['error']) echo "Error: {$result['error']}\n";
        echo "Full output:\n{$result['output']}\n";
    }
}

function handleSpeechGeneration(): void
{
    echo "\n--- Text-to-Speech Generation ---\n";
    $title = askUser("Enter a title for the speech file:");
    if (empty($title)) {
        echo "Error: Title cannot be empty.\n";
        return;
    }
    
    $text = askUser("Enter text to convert to speech:");
    if (empty($text)) {
        echo "Error: Text cannot be empty.\n";
        return;
    }
    
    $result = generateSpeech($title, $text);
    if ($result['success']) {
        echo "\n✓ Speech generated: {$result['wavPath']}\n";
        echo "✓ Text saved: " . dirname($result['wavPath']) . "/{$title}.txt\n";
    } else {
        echo "\n✗ Speech generation failed.\n";
        if ($result['error']) echo "Error: {$result['error']}\n";
        echo "Full output:\n{$result['output']}\n";
    }
}

function handleMusicGeneration(): void
{
    echo "\n--- Music Generation ---\n";
    $topic = askUser("Enter a topic for the music (e.g., Adventure, Scary, Relaxing):");
    if (empty($topic)) {
        echo "Error: Topic cannot be empty.\n";
        return;
    }
    
    $secondsInput = askUser("How many seconds of music do you want? (e.g., 5, 10):");
    $seconds = (int)$secondsInput;
    if ($seconds <= 0) {
        echo "Warning: Invalid duration, using default of 5 seconds.\n";
        $seconds = 5;
    }
    
    $title = askUser("Enter a title for the music file:");
    if (empty($title)) {
        echo "Error: Title cannot be empty.\n";
        return;
    }
    
    $result = generateMusic($topic, $seconds, $title);
    if ($result['success']) {
        echo "\n✓ Music generated: {$result['wavPath']}\n";
    } else {
        echo "\n✗ Music generation failed.\n";
        if ($result['error']) echo "Error: {$result['error']}\n";
        echo "Full output:\n{$result['output']}\n";
    }
}

function getOutputFiles(string $pattern): array
{
    $outputDir = __DIR__ . '/output';
    $files = glob($outputDir . '/' . $pattern);
    return $files ?: [];
}

function generateVideo(string $imagePath, string $audioPath, string $musicPath = null, string $srtPath = null, bool $overwrite = false, bool $version = false): array
{
    $pythonScript = __DIR__ . '/generate_video.py';
    $outputDir = __DIR__ . '/output';
    
    $overwriteFlag = $overwrite ? '--overwrite' : '';
    $versionFlag = $version ? '--version' : '';
    $musicFlag = $musicPath ? '--music ' . escapeshellarg($musicPath) : '';
    $srtFlag = $srtPath ? '--srt ' . escapeshellarg($srtPath) : '';
    
    $command = sprintf(
        'python3 %s %s %s %s %s --output-dir %s %s %s 2>&1',
        escapeshellarg($pythonScript),
        escapeshellarg($imagePath),
        escapeshellarg($audioPath),
        $musicFlag,
        $srtFlag,
        escapeshellarg($outputDir),
        $overwriteFlag,
        $versionFlag
    );
    
    echo "Generating video with subtitles, please wait...\n";
    
    exec($command, $output, $returnCode);
    
    $fullOutput = implode("\n", $output);
    $videoPath = null;
    $error = null;
    
    foreach ($output as $line) {
        if (strpos($line, 'SUCCESS:') === 0) {
            $videoPath = substr($line, 8);
        } elseif (strpos($line, 'ERROR:') === 0) {
            $error = substr($line, 6);
        }
    }
    
    return [
        'success' => $returnCode === 0 && $videoPath !== null,
        'videoPath' => $videoPath,
        'error' => $error,
        'output' => $fullOutput
    ];
}

function handleVideoGeneration(): void
{
    echo "\n--- Video Generation ---\n";
    
    // List all images
    $images = getOutputFiles('*.png');
    if (empty($images)) {
        echo "Error: No images found in output directory.\n";
        echo "Please generate an image first.\n";
        return;
    }
    
    // List all audio files
    $audioFiles = getOutputFiles('*.wav');
    if (empty($audioFiles)) {
        echo "Error: No audio files found in output directory.\n";
        echo "Please generate speech or music first.\n";
        return;
    }

    // List all SRT files
    $srtFiles = getOutputFiles('*.srt');
    
    // Display images
    echo "\nAvailable Images:\n";
    foreach ($images as $index => $image) {
        $filename = basename($image);
        echo "  [$index] $filename\n";
    }
    
    // Select image
    $imageIndex = askUser("\nSelect image number:");
    if (!is_numeric($imageIndex) || $imageIndex < 0 || $imageIndex >= count($images)) {
        echo "Error: Invalid selection.\n";
        return;
    }
    $selectedImage = $images[(int)$imageIndex];
    
    // Display audio files for main sound (speech)
    echo "\nAvailable Audio Files (Select main sound/speech):\n";
    foreach ($audioFiles as $index => $audio) {
        $filename = basename($audio);
        echo "  [$index] $filename\n";
    }
    
    // Select main audio
    $audioIndex = askUser("\nSelect main sound number:");
    if (!is_numeric($audioIndex) || $audioIndex < 0 || $audioIndex >= count($audioFiles)) {
        echo "Error: Invalid selection.\n";
        return;
    }
    $selectedAudio = $audioFiles[(int)$audioIndex];

    // Display audio files for background music
    echo "\nAvailable Audio Files (Select background music or press enter to skip):\n";
    foreach ($audioFiles as $index => $audio) {
        $filename = basename($audio);
        echo "  [$index] $filename\n";
    }
    
    // Select background music
    $musicPath = null;
    $musicIndexInput = askUser("\nSelect music number (optional):");
    if ($musicIndexInput !== "" && is_numeric($musicIndexInput)) {
        $musicIndex = (int)$musicIndexInput;
        if ($musicIndex >= 0 && $musicIndex < count($audioFiles)) {
            $musicPath = $audioFiles[$musicIndex];
        }
    }

    // Subtitle selection
    $selectedSrt = null;
    if (!empty($srtFiles)) {
        $mainAudioName = basename($selectedAudio, '.wav');
        echo "\nAvailable Subtitles (Recommended: {$mainAudioName}.srt):\n";
        foreach ($srtFiles as $index => $srt) {
            $filename = basename($srt);
            $indicator = ($filename === $mainAudioName . '.srt') ? " [Recommended]" : "";
            echo "  [$index] $filename$indicator\n";
        }
        
        $srtIndexInput = askUser("\nSelect subtitle number (or press enter to skip):");
        if ($srtIndexInput !== "" && is_numeric($srtIndexInput)) {
            $srtIndex = (int)$srtIndexInput;
            if ($srtIndex >= 0 && $srtIndex < count($srtFiles)) {
                $selectedSrt = $srtFiles[$srtIndex];
            }
        }
    } else {
        echo "\nNo SRT files found. Skipping subtitles.\n";
    }
    
    // Check if video already exists
    $imageName = basename($selectedImage, '.png');
    $outputDir = __DIR__ . '/output';
    $videoPath = $outputDir . '/' . $imageName . '.mp4';
    
    $overwrite = false;
    $version = false;
    
    if (file_exists($videoPath)) {
        echo "\n⚠ Video already exists: $imageName.mp4\n";
        echo "1. Overwrite\n";
        echo "2. Save as versioned file\n";
        echo "3. Cancel\n";
        
        $choice = askUser("Choose an option (1-3):");
        
        switch ($choice) {
            case '1':
                $overwrite = true;
                break;
            case '2':
                $version = true;
                break;
            case '3':
                echo "Cancelled.\n";
                return;
            default:
                echo "Invalid option. Cancelling.\n";
                return;
        }
    }
    
    // Generate video
    echo "\nCreating video...\n";
    echo "  Image: " . basename($selectedImage) . "\n";
    echo "  Main Sound: " . basename($selectedAudio) . "\n";
    if ($musicPath) echo "  Background Music: " . basename($musicPath) . "\n";
    if ($selectedSrt) echo "  Subtitles: " . basename($selectedSrt) . " (hard-burned)\n";
    
    $result = generateVideo($selectedImage, $selectedAudio, $musicPath, $selectedSrt, $overwrite, $version);
    if ($result['success']) {
        echo "\n✓ Video created: {$result['videoPath']}\n";
    } else {
        echo "\n✗ Video creation failed.\n";
        if ($result['error']) echo "Error: {$result['error']}\n";
        echo "Full output:\n{$result['output']}\n";
    }
}

function generateSRT(string $txtPath, string $wavPath): array
{
    $pythonScript = __DIR__ . '/generate_srt.py';
    $outputDir = __DIR__ . '/output';
    
    $command = sprintf(
        'python3 %s %s %s --output-dir %s 2>&1',
        escapeshellarg($pythonScript),
        escapeshellarg($txtPath),
        escapeshellarg($wavPath),
        escapeshellarg($outputDir)
    );
    
    echo "Generating SRT file, please wait...\n";
    
    exec($command, $output, $returnCode);
    
    $fullOutput = implode("\n", $output);
    $srtPath = null;
    $error = null;
    
    foreach ($output as $line) {
        if (strpos($line, 'SUCCESS:') === 0) {
            $srtPath = substr($line, 8);
        } elseif (strpos($line, 'ERROR:') === 0) {
            $error = substr($line, 6);
        }
    }
    
    return [
        'success' => $returnCode === 0 && $srtPath !== null,
        'srtPath' => $srtPath,
        'error' => $error,
        'output' => $fullOutput
    ];
}

function handleSRTGeneration(): void
{
    echo "\n--- SRT Subtitle Generation ---\n";
    
    // List all txt files
    $txtFiles = getOutputFiles('*.txt');
    if (empty($txtFiles)) {
        echo "Error: No text files found in output directory.\n";
        echo "Please generate speech first.\n";
        return;
    }
    
    // Display txt files
    echo "\nAvailable Text Files:\n";
    foreach ($txtFiles as $index => $txtFile) {
        $filename = basename($txtFile);
        echo "  [$index] $filename\n";
    }
    
    // Select txt file
    $txtIndex = askUser("\nSelect text file number:");
    if (!is_numeric($txtIndex) || $txtIndex < 0 || $txtIndex >= count($txtFiles)) {
        echo "Error: Invalid selection.\n";
        return;
    }
    $selectedTxt = $txtFiles[(int)$txtIndex];
    
    // Find corresponding wav file
    $txtName = basename($selectedTxt, '.txt');
    $outputDir = __DIR__ . '/output';
    $wavPath = $outputDir . '/' . $txtName . '.wav';
    
    if (!file_exists($wavPath)) {
        echo "Error: Audio file not found for '$txtName'.\n";
        echo "Expected: $txtName.wav\n";
        return;
    }
    
    echo "Found corresponding audio file: $txtName.wav\n";
    
    // Generate SRT
    $result = generateSRT($selectedTxt, $wavPath);
    if ($result['success']) {
        echo "\n✓ SRT file created: {$result['srtPath']}\n";
    } else {
        echo "\n✗ SRT generation failed.\n";
        if ($result['error']) echo "Error: {$result['error']}\n";
        echo "Full output:\n{$result['output']}\n";
    }
}

function handleAutomatedWorkflow(): void
{
    echo "\n========================================\n";
    echo "  AUTOMATED VIDEO WORKFLOW\n";
    echo "  (Image + Speech + Music + Subtitles)\n";
    echo "========================================\n\n";
    
    // Step 1: Get Image Prompt
    $imagePrompt = askUser("Enter prompt for image generation:");
    if (empty($imagePrompt)) {
        echo "Error: Image prompt cannot be empty.\n";
        return;
    }
    
    // Step 2: Get Speech Info
    $speechTitle = askUser("Enter title for the speech:");
    if (empty($speechTitle)) {
        echo "Error: Speech title cannot be empty.\n";
        return;
    }
    
    $speechText = askUser("Enter text to convert to speech:");
    if (empty($speechText)) {
        echo "Error: Speech text cannot be empty.\n";
        return;
    }
    
    // Step 3: Get Music Info
    $musicTopic = askUser("Enter topic for background music (e.g., Adventure, Scary, Relaxing):");
    if (empty($musicTopic)) {
        echo "Error: Music topic cannot be empty.\n";
        return;
    }
    
    $musicSecondsInput = askUser("How many seconds of music? (e.g., 5, 10):");
    $musicSeconds = (int)$musicSecondsInput;
    if ($musicSeconds <= 0) {
        echo "Warning: Invalid duration, using default of 5 seconds.\n";
        $musicSeconds = 5;
    }
    
    $musicTitle = askUser("Enter title for the music file:");
    if (empty($musicTitle)) {
        echo "Error: Music title cannot be empty.\n";
        return;
    }
    
    echo "\n========================================\n";
    echo "  Starting Automated Generation...\n";
    echo "========================================\n";
    
    // Step 4: Generate Image
    echo "\n[1/6] Generating Image...\n";
    $imageResult = generateImage($imagePrompt);
    if (!$imageResult['success']) {
        echo "\n✗ Image generation failed.\n";
        if ($imageResult['error']) echo "Error: {$imageResult['error']}\n";
        return;
    }
    $imagePath = $imageResult['imagePath'];
    echo "✓ Image created: $imagePath\n";
    
    // Step 5: Generate Speech
    echo "\n[2/6] Generating Speech...\n";
    $speechResult = generateSpeech($speechTitle, $speechText);
    if (!$speechResult['success']) {
        echo "\n✗ Speech generation failed.\n";
        if ($speechResult['error']) echo "Error: {$speechResult['error']}\n";
        return;
    }
    $speechWavPath = $speechResult['wavPath'];
    $speechTxtPath = dirname($speechWavPath) . '/' . $speechTitle . '.txt';
    echo "✓ Speech created: $speechWavPath\n";
    echo "✓ Text saved: $speechTxtPath\n";
    
    // Step 6: Generate Music
    echo "\n[3/6] Generating Music...\n";
    $musicResult = generateMusic($musicTopic, $musicSeconds, $musicTitle);
    if (!$musicResult['success']) {
        echo "\n✗ Music generation failed.\n";
        if ($musicResult['error']) echo "Error: {$musicResult['error']}\n";
        return;
    }
    $musicWavPath = $musicResult['wavPath'];
    echo "✓ Music created: $musicWavPath\n";
    
    // Step 7: Generate SRT
    echo "\n[4/6] Generating SRT Subtitles...\n";
    $srtResult = generateSRT($speechTxtPath, $speechWavPath);
    if (!$srtResult['success']) {
        echo "\n✗ SRT generation failed.\n";
        if ($srtResult['error']) echo "Error: {$srtResult['error']}\n";
        return;
    }
    $srtPath = $srtResult['srtPath'];
    echo "✓ SRT created: $srtPath\n";
    
    // Step 8: Generate Video
    echo "\n[5/6] Generating Final Video...\n";
    $videoResult = generateVideo($imagePath, $speechWavPath, $musicWavPath, $srtPath, false, false);
    if (!$videoResult['success']) {
        echo "\n✗ Video generation failed.\n";
        if ($videoResult['error']) echo "Error: {$videoResult['error']}\n";
        return;
    }
    $videoPath = $videoResult['videoPath'];
    echo "✓ Video created: $videoPath\n";
    
    // Step 9: Zip everything
    echo "\n[6/6] Zipping all generated files...\n";
    $zipName = basename($imagePath, '.png') . '_package.tar.gz';
    $outputDir = __DIR__ . '/output';
    $zipPath = $outputDir . '/' . $zipName;
    
    $filesToZip = [
        basename($imagePath),
        basename($speechWavPath),
        basename($speechTxtPath),
        basename($musicWavPath),
        basename($srtPath),
        basename($videoPath)
    ];
    
    $command = sprintf(
        'cd %s && tar -czf %s %s',
        escapeshellarg($outputDir),
        escapeshellarg($zipName),
        implode(' ', array_map('escapeshellarg', $filesToZip))
    );
    
    exec($command, $output, $returnCode);
    
    // Summary
    echo "\n========================================\n";
    echo "  WORKFLOW COMPLETED SUCCESSFULLY!\n";
    echo "========================================\n";
    echo "  Image: " . basename($imagePath) . "\n";
    echo "  Speech: " . basename($speechWavPath) . "\n";
    echo "  Music: " . basename($musicWavPath) . "\n";
    echo "  Subtitles: " . basename($srtPath) . "\n";
    echo "  Video: " . basename($videoPath) . "\n";
    if ($returnCode === 0) {
        echo "  Package: $zipName\n";
    }
    echo "========================================\n";
}

function handleFileDeletion(): void
{
    echo "\n--- File Management (Delete Assets) ---\n";
    $outputDir = __DIR__ . '/output';
    $files = scandir($outputDir);
    
    // Filter out system files, directories, and hidden files
    $assets = [];
    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || is_dir($outputDir . '/' . $file)) continue;
        
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        if ($ext === 'php' || $ext === 'py') continue;
        
        $assets[] = $file;
    }
    
    if (empty($assets)) {
        echo "No assets found to delete.\n";
        return;
    }
    
    echo "\nAvailable Assets:\n";
    foreach ($assets as $index => $asset) {
        echo "  [$index] $asset\n";
    }
    
    $selection = askUser("\nEnter numbers to delete (comma separated, e.g. 0,2,3) or 'all':");
    
    $toDelete = [];
    if (strtolower($selection) === 'all') {
        $toDelete = $assets;
    } else {
        $indices = explode(',', $selection);
        foreach ($indices as $idx) {
            $idx = trim($idx);
            if (isset($assets[$idx])) {
                $toDelete[] = $assets[$idx];
            }
        }
    }
    
    if (empty($toDelete)) {
        echo "No valid files selected for deletion.\n";
        return;
    }
    
    echo "\nYou have selected the following files for deletion:\n";
    foreach ($toDelete as $file) {
        echo "  - $file\n";
    }
    
    $confirm = askUser("\nAre you sure you want to delete these " . count($toDelete) . " files? (y/n):");
    if (strtolower($confirm) === 'y') {
        foreach ($toDelete as $file) {
            if (unlink($outputDir . '/' . $file)) {
                echo "✓ Deleted: $file\n";
            } else {
                echo "✗ Failed to delete: $file\n";
            }
        }
    } else {
        echo "Deletion cancelled.\n";
    }
}

function main(): int
{
    while (true) {
        echo "\n========================================\n";
        echo "  AI Asset Generator (Local Models)\n";
        echo "========================================\n";
        echo "1. Generate Image (aMUSEd-256)\n";
        echo "2. Generate Speech (Piper)\n";
        echo "3. Generate Music (MusicGen-small)\n";
        echo "4. Create Video (Image + Audio -> MP4)\n";
        echo "5. Generate SRT Subtitles\n";
        echo "6. Automated Workflow (Full Pipeline + Zip)\n";
        echo "7. Manage Files (Delete Assets)\n";
        echo "8. Exit\n";
        echo "----------------------------------------\n";
        
        $choice = askUser("Choose an option (1-8):");
        
        switch ($choice) {
            case '1':
                handleImageGeneration();
                break;
            case '2':
                handleSpeechGeneration();
                break;
            case '3':
                handleMusicGeneration();
                break;
            case '4':
                handleVideoGeneration();
                break;
            case '5':
                handleSRTGeneration();
                break;
            case '6':
                handleAutomatedWorkflow();
                break;
            case '7':
                handleFileDeletion();
                break;
            case '8':
                echo "Goodbye!\n";
                return 0;
            default:
                echo "Invalid option. Please try again.\n";
        }
    }
}


// Run the main function
exit(main());
