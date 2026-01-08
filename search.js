document.addEventListener('DOMContentLoaded', () => {
    // 1. Get the input field
    const searchInput = document.getElementById('searchInput');

    // Only run this code if the search bar actually exists on the page
    if (searchInput) {
        // 2. Get all the topic items
        const topics = document.querySelectorAll('.topic');
        // 3. Get all the sections (so we can hide empty ones)
        const sections = document.querySelectorAll('.section');

        // 4. Listen for typing
        searchInput.addEventListener('keyup', function(event) {
            const searchText = event.target.value.toLowerCase();

            // Loop through every section
            sections.forEach(section => {
                let hasVisibleTopics = false;
                const sectionTopics = section.querySelectorAll('.topic');

                // Loop through every topic in this section
                sectionTopics.forEach(topic => {
                    const titleElement = topic.querySelector('.topic-title');
                    // Safety check: ensure the title exists
                    if (titleElement) {
                        const title = titleElement.innerText.toLowerCase();

                        // Check if text matches
                        if (title.includes(searchText)) {
                            topic.style.display = 'flex'; // Show it
                            hasVisibleTopics = true;
                        } else {
                            topic.style.display = 'none'; // Hide it
                        }
                    }
                });

                // If a section has no visible topics, hide the whole section
                if (hasVisibleTopics) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        });
    }
});
// Mobile-friendly dropdown
document.addEventListener('DOMContentLoaded', function() {
    const dropdowns = document.querySelectorAll('.teacher-actions-dropdown');

    dropdowns.forEach(dropdown => {
        const button = dropdown.querySelector('.unified-bin');
        const content = dropdown.querySelector('.dropdown-content');

        // Toggle on click for mobile
        button.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                content.style.display = content.style.display === 'block' ? 'none' : 'block';
            }
        });

        // Close when clicking outside
        document.addEventListener('click', function(e) {
            if (!dropdown.contains(e.target)) {
                content.style.display = 'none';
            }
        });
    });
});