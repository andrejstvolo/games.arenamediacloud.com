import React, { useState, useEffect } from 'react';
import axios from 'axios';

const SocialMediaShare = ({ type, id }) => {
    const [platforms, setPlatforms] = useState([]);
    const [selectedPlatform, setSelectedPlatform] = useState('');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState(null);
    const [options, setOptions] = useState({
        include_score: true,
        include_thumbnail: true,
        include_video: true,
    });

    useEffect(() => {
        fetchPlatforms();
    }, []);

    const fetchPlatforms = async () => {
        try {
            const response = await axios.get('/social-media/platforms');
            setPlatforms(response.data.platforms);
            if (response.data.platforms.length > 0) {
                setSelectedPlatform(response.data.platforms[0].name);
            }
        } catch (error) {
            console.error('Error fetching platforms:', error);
            setError('Failed to load social media platforms');
        }
    };

    const handleShare = async () => {
        setLoading(true);
        setError(null);
        setSuccess(null);

        try {
            const endpoint = type === 'game' 
                ? `/social-media/games/${id}/share`
                : `/social-media/highlights/${id}/share`;

            const response = await axios.post(endpoint, {
                platform: selectedPlatform,
                ...options,
            });

            setSuccess({
                message: response.data.message,
                url: response.data.data.url,
            });
        } catch (error) {
            setError(error.response?.data?.message || 'Failed to share content');
        } finally {
            setLoading(false);
        }
    };

    const handleOptionChange = (option) => {
        setOptions(prev => ({
            ...prev,
            [option]: !prev[option],
        }));
    };

    return (
        <div className="bg-white rounded-lg shadow-lg p-6">
            <h2 className="text-2xl font-bold mb-4">Share to Social Media</h2>

            <div className="space-y-4">
                <div>
                    <label className="block text-sm font-medium text-gray-700">
                        Select Platform
                    </label>
                    <select
                        value={selectedPlatform}
                        onChange={(e) => setSelectedPlatform(e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        {platforms.map((platform) => (
                            <option key={platform.name} value={platform.name}>
                                {platform.display_name}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="space-y-2">
                    <h3 className="text-lg font-medium text-gray-900">Options</h3>
                    {type === 'game' ? (
                        <>
                            <label className="flex items-center">
                                <input
                                    type="checkbox"
                                    checked={options.include_score}
                                    onChange={() => handleOptionChange('include_score')}
                                    className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                />
                                <span className="ml-2 text-sm text-gray-700">
                                    Include Score
                                </span>
                            </label>
                            <label className="flex items-center">
                                <input
                                    type="checkbox"
                                    checked={options.include_thumbnail}
                                    onChange={() => handleOptionChange('include_thumbnail')}
                                    className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                />
                                <span className="ml-2 text-sm text-gray-700">
                                    Include Thumbnail
                                </span>
                            </label>
                        </>
                    ) : (
                        <>
                            <label className="flex items-center">
                                <input
                                    type="checkbox"
                                    checked={options.include_video}
                                    onChange={() => handleOptionChange('include_video')}
                                    className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                />
                                <span className="ml-2 text-sm text-gray-700">
                                    Include Video
                                </span>
                            </label>
                            <label className="flex items-center">
                                <input
                                    type="checkbox"
                                    checked={options.include_thumbnail}
                                    onChange={() => handleOptionChange('include_thumbnail')}
                                    className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                />
                                <span className="ml-2 text-sm text-gray-700">
                                    Include Thumbnail
                                </span>
                            </label>
                        </>
                    )}
                </div>

                <button
                    onClick={handleShare}
                    disabled={loading || !selectedPlatform}
                    className={`w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white ${
                        loading || !selectedPlatform
                            ? 'bg-blue-400 cursor-not-allowed'
                            : 'bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500'
                    }`}
                >
                    {loading ? 'Sharing...' : 'Share'}
                </button>

                {error && (
                    <div className="mt-4 bg-red-50 border border-red-200 rounded-lg p-4">
                        <p className="text-red-700">{error}</p>
                    </div>
                )}

                {success && (
                    <div className="mt-4 bg-green-50 border border-green-200 rounded-lg p-4">
                        <p className="text-green-700">{success.message}</p>
                        <a
                            href={success.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-2 inline-block text-sm text-blue-600 hover:text-blue-800"
                        >
                            View on {selectedPlatform}
                        </a>
                    </div>
                )}
            </div>
        </div>
    );
};

export default SocialMediaShare; 