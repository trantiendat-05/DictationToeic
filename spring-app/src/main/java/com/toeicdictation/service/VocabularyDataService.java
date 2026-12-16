package com.toeicdictation.service;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.config.AppEnvConfig;
import org.springframework.stereotype.Service;

import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@Service
public class VocabularyDataService {
    private final AppEnvConfig envConfig;
    private final ObjectMapper objectMapper;
    private volatile Map<String, Object> cachedData = null;

    public VocabularyDataService(AppEnvConfig envConfig, ObjectMapper objectMapper) {
        this.envConfig = envConfig;
        this.objectMapper = objectMapper;
    }

    @SuppressWarnings("unchecked")
    public Map<String, Object> loadData() {
        if (cachedData != null) {
            return cachedData;
        }
        Path jsonPath = envConfig.resolveDataFile("data/vocabulary_data.json");
        if (Files.isRegularFile(jsonPath)) {
            try {
                Map<String, Object> data = objectMapper.readValue(Files.readAllBytes(jsonPath), new TypeReference<>() {});
                if (data != null) {
                    cachedData = data;
                    return data;
                }
            } catch (Exception ignored) {
            }
        }
        Map<String, Object> empty = new LinkedHashMap<>();
        empty.put("groups", Collections.emptyList());
        empty.put("topics", Collections.emptyList());
        empty.put("words", Collections.emptyList());
        return empty;
    }

    @SuppressWarnings("unchecked")
    public List<Map<String, Object>> getGroups() {
        Object o = loadData().get("groups");
        return o instanceof List<?> l ? (List<Map<String, Object>>) l : Collections.emptyList();
    }

    @SuppressWarnings("unchecked")
    public List<Map<String, Object>> getTopics() {
        Object o = loadData().get("topics");
        return o instanceof List<?> l ? (List<Map<String, Object>>) l : Collections.emptyList();
    }

    @SuppressWarnings("unchecked")
    public List<Map<String, Object>> getWords() {
        Object o = loadData().get("words");
        return o instanceof List<?> l ? (List<Map<String, Object>>) l : Collections.emptyList();
    }
}
