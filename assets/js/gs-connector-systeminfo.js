/**
 * Copies formatted system information text from the .info-container element to clipboard.
 * It extracts all <h3> headings and <td> values inside .info-content, formats them,
 * and shows a temporary success message upon successful copy.
 */

function copySystemInfo() {
    const systemInfoContainer = document.querySelector('.info-container');
    const systemInfoElements = systemInfoContainer.querySelectorAll('.info-content h3, .info-content td');
    let systemInfoText = ''; // Initialize with an empty string

    let currentHeading = ''; // To keep track of the current heading

    systemInfoElements.forEach((element) => {
        if (element.innerText) {
            const tagName = element.tagName.toLowerCase();
            if (tagName === 'h3') {
                if (currentHeading !== '') {
                    systemInfoText += currentHeading.trim() + '\n\n'; // Add a newline before the next heading
                } else {
                    systemInfoText += `**${element.innerText}**\n\n`; // Make h3 bold and add extra space after it
                    currentHeading = '';
                }
                // currentHeading = element.innerText;
                // systemInfoText += `${currentHeading}\n`; // Add heading on a new line
            } else if (tagName === 'td') {
                const labelElement = element.previousElementSibling;

                if (labelElement && labelElement.innerText) {
                    let label = labelElement.innerText.trim(); // Keep the label as is (no underscores)
                    systemInfoText += `${label}: ${element.innerText.trim()}\n`; // Format the row as key-value pair
                }

            }
        }
    });

    // Copy the formatted text to the clipboard
    navigator.clipboard.writeText(systemInfoText.trim())
        .then(() => {
            const messageElement = document.createElement('div');
            messageElement.textContent = 'System info copied!';
            messageElement.classList.add('copy-success-message');
            document.body.appendChild(messageElement);

            setTimeout(() => {
                messageElement.remove();
            }, 3000);
        })
        .catch((error) => {
            console.error('Unable to copy system info:', error);
        });
}

/**
 * jQuery ready handler to toggle visibility of various info containers
 * when their corresponding buttons are clicked.
 */

jQuery(document).ready(function ($) {
    $("#show-info-button").click(function () {
        $("#info-container").slideToggle();
    });
    $("#show-wordpress-info-button").click(function () {
        $("#wordpress-info-container").slideToggle();
    });
    $("#show-Drop-info-button").click(function () {
        $("#Drop-info-container").slideToggle();
    });
    $("#show-active-info-button").click(function () {
        $("#active-info-container").slideToggle();
    });
    $("#show-netplug-info-button").click(function () {
        $("#netplug-info-container").slideToggle();
    });
    $("#show-acplug-info-button").click(function () {
        $("#acplug-info-container").slideToggle();
    });
    $("#show-server-info-button").click(function () {
        $("#server-info-container").slideToggle();
    });
    $("#show-database-info-button").click(function () {
        $("#database-info-container").slideToggle();
    });
    $("#show-wrcons-info-button").click(function () {
        $("#wrcons-info-container").slideToggle();
    });
    $("#show-ftps-info-button").click(function () {
        $("#ftps-info-container").slideToggle();
    });
});
