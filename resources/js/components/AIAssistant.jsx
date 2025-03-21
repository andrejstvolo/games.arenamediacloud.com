import React, { useState, useEffect } from 'react';
import axios from 'axios';

const AIAssistant = () => {
    const [command, setCommand] = useState('');
    const [response, setResponse] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [availableCommands, setAvailableCommands] = useState([]);
    const [showCommands, setShowCommands] = useState(false);

    useEffect(() => {
        fetchAvailableCommands();
    }, []);

    const fetchAvailableCommands = async () => {
        try {
            const response = await axios.get('/ai-assistant/commands');
            setAvailableCommands(response.data.commands);
        } catch (error) {
            console.error('Error fetching commands:', error);
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            const response = await axios.post('/ai-assistant/command', {
                command: command
            });
            setResponse(response.data);
        } catch (error) {
            setError(error.response?.data?.message || 'An error occurred');
        } finally {
            setLoading(false);
        }
    };

    const renderResponse = () => {
        if (!response) return null;

        if (!response.success) {
            return (
                <div className="bg-red-50 border border-red-200 rounded-lg p-4 mt-4">
                    <p className="text-red-700">{response.message}</p>
                </div>
            );
        }

        return (
            <div className="bg-white border border-gray-200 rounded-lg p-4 mt-4">
                <h3 className="text-lg font-semibold mb-2">Response:</h3>
                <pre className="bg-gray-50 p-4 rounded-lg overflow-x-auto">
                    {JSON.stringify(response.data, null, 2)}
                </pre>
            </div>
        );
    };

    return (
        <div className="max-w-2xl mx-auto p-4">
            <div className="bg-white rounded-lg shadow-lg p-6">
                <h2 className="text-2xl font-bold mb-4">AI Assistant</h2>
                
                <button
                    onClick={() => setShowCommands(!showCommands)}
                    className="mb-4 text-blue-600 hover:text-blue-800"
                >
                    {showCommands ? 'Hide Available Commands' : 'Show Available Commands'}
                </button>

                {showCommands && (
                    <div className="mb-6 bg-gray-50 p-4 rounded-lg">
                        <h3 className="text-lg font-semibold mb-2">Available Commands:</h3>
                        <ul className="space-y-2">
                            {availableCommands.map((cmd, index) => (
                                <li key={index} className="border-b border-gray-200 pb-2">
                                    <h4 className="font-medium">{cmd.name}</h4>
                                    <p className="text-gray-600 text-sm">{cmd.description}</p>
                                    <ul className="mt-2 space-y-1">
                                        {cmd.examples.map((example, idx) => (
                                            <li key={idx} className="text-sm text-gray-500">
                                                • {example}
                                            </li>
                                        ))}
                                    </ul>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label htmlFor="command" className="block text-sm font-medium text-gray-700">
                            Enter your command
                        </label>
                        <textarea
                            id="command"
                            value={command}
                            onChange={(e) => setCommand(e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            rows={3}
                            placeholder="e.g., Create tomorrow's basketball game in RKL league at 19:00"
                        />
                    </div>

                    <button
                        type="submit"
                        disabled={loading || !command.trim()}
                        className={`w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white ${
                            loading || !command.trim()
                                ? 'bg-blue-400 cursor-not-allowed'
                                : 'bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500'
                        }`}
                    >
                        {loading ? 'Processing...' : 'Send Command'}
                    </button>
                </form>

                {error && (
                    <div className="mt-4 bg-red-50 border border-red-200 rounded-lg p-4">
                        <p className="text-red-700">{error}</p>
                    </div>
                )}

                {renderResponse()}
            </div>
        </div>
    );
};

export default AIAssistant; 